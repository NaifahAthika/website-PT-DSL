<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\KnowledgeArticle as Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * K3 — Artikel Pengetahuan (F-06, F-07, F-08): templat kodifikasi, tag, dokumen terkait,
 * alur status Draf → Menunggu Verifikasi → Terbit/Revisi/Ditolak, hak akses per peran,
 * activity log, dan pencegahan manipulasi penulis/verifikator.
 */
class ArtikelTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/kms-kodifikasi/artikel';

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function document(string $title = 'SOP Pengurusan PEB'): Document
    {
        return Document::create(['category_id' => $this->category->id, 'uploaded_by' => $this->admin->id, 'title' => $title, 'doc_type' => 'SOP']);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Prosedur Pengajuan PEB', 'type' => 'SOP', 'category_id' => $this->category->id,
            'summary' => 'Panduan menyiapkan PEB.', 'content' => "1. Terima invoice.\n2. Input data PEB.",
            'problem_solution' => 'Jika ditolak, periksa kode HS.', ...$overrides,
        ];
    }

    private function article(string $status = Article::STATUS_DRAF, array $attributes = []): Article
    {
        return Article::create([
            ...$this->payload(), 'author_id' => $this->admin->id, 'status' => $status,
            'published_at' => $status === Article::STATUS_TERBIT ? now() : null, ...$attributes,
        ]);
    }

    /* ------------------------------------------------------------------ CRUD */

    public function test_admin_writes_a_draft_with_tags_and_related_documents(): void
    {
        $document = $this->document();
        Tag::create(['name' => 'PEB']);

        $this->actingAs($this->admin)
            ->post(self::BASE, $this->payload(['tags' => 'peb, HS,  ekspor , hs', 'document_ids' => [$document->id]]))
            ->assertSessionHasNoErrors();

        $article = Article::firstOrFail();
        $this->assertSame(Article::STATUS_DRAF, $article->status);
        $this->assertTrue($article->author->is($this->admin));
        $this->assertTrue($article->category->is($this->category));
        $this->assertEqualsCanonicalizing(['PEB', 'HS', 'ekspor'], $article->tags->pluck('name')->all());
        $this->assertSame(3, Tag::count(), 'Tag "peb" memakai tag "PEB" yang sudah ada (tanpa duplikat).');
        $this->assertTrue($article->documents->first()->is($document));
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.created', 'subject_id' => $article->id, 'user_id' => $this->admin->id]);

        $this->get(self::BASE.'/'.$article->id)->assertOk()
            ->assertSee(['Prosedur Pengajuan PEB', 'Ringkasan', 'Langkah Kerja', 'Kendala dan Solusi', 'SOP Pengurusan PEB', 'HS', 'Draf'])
            ->assertSee(route('kms.kodifikasi.dokumen.show', $document), false);
    }

    public function test_request_cannot_set_author_verifier_status_or_publish_date(): void
    {
        $other = $this->user(User::ROLE_PEGAWAI);

        $this->actingAs($this->admin)->post(self::BASE, $this->payload([
            'author_id' => $other->id, 'verified_by' => $other->id, 'status' => Article::STATUS_TERBIT,
            'published_at' => '2020-01-01', 'review_note' => 'X', 'view_count' => 999,
        ]))->assertSessionHasNoErrors();

        $article = Article::firstOrFail();
        $this->assertSame($this->admin->id, $article->author_id);
        $this->assertNull($article->verified_by);
        $this->assertSame(Article::STATUS_DRAF, $article->status);
        $this->assertNull($article->published_at);
        $this->assertNull($article->review_note);
        $this->assertSame(0, $article->view_count);

        // Hal yang sama saat mengubah dan saat verifikasi
        $this->put(self::BASE.'/'.$article->id, $this->payload(['author_id' => $other->id, 'status' => Article::STATUS_TERBIT]));
        $this->assertSame($this->admin->id, $article->fresh()->author_id);
        $this->assertSame(Article::STATUS_DRAF, $article->fresh()->status);

        $this->post(self::BASE.'/'.$article->id.'/ajukan');
        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'terbit', 'verified_by' => $other->id]);
        $this->assertSame($this->admin->id, $article->fresh()->verified_by);
    }

    public function test_each_field_is_validated(): void
    {
        $this->actingAs($this->admin);

        $this->post(self::BASE, [])->assertSessionHasErrors(['title', 'type', 'category_id']);
        $this->post(self::BASE, $this->payload(['type' => 'Gosip']))->assertSessionHasErrors('type');
        $this->post(self::BASE, $this->payload(['category_id' => 999]))->assertSessionHasErrors('category_id');
        $this->post(self::BASE, $this->payload(['title' => str_repeat('a', 201)]))->assertSessionHasErrors('title');
        $this->post(self::BASE, $this->payload(['summary' => str_repeat('a', 1001)]))->assertSessionHasErrors('summary');
        $this->post(self::BASE, $this->payload(['content' => str_repeat('a', 20001)]))->assertSessionHasErrors('content');
        $this->post(self::BASE, $this->payload(['problem_solution' => str_repeat('a', 10001)]))->assertSessionHasErrors('problem_solution');
        $this->post(self::BASE, $this->payload(['tags' => implode(',', range(1, 11))]))->assertSessionHasErrors('tags');
        $this->post(self::BASE, $this->payload(['tags' => str_repeat('x', 51)]))->assertSessionHasErrors('tags.0');
        $this->post(self::BASE, $this->payload(['document_ids' => [999]]))->assertSessionHasErrors('document_ids.0');

        $doc = $this->document();
        $this->post(self::BASE, $this->payload(['document_ids' => [$doc->id, $doc->id]]))->assertSessionHasErrors('document_ids.0');

        // Draf boleh belum lengkap
        $this->post(self::BASE, $this->payload(['summary' => null, 'content' => null, 'problem_solution' => null]))->assertSessionHasNoErrors();
        $this->assertSame(1, Article::count());
    }

    public function test_admin_updates_article_tags_and_documents_without_duplicates(): void
    {
        $docA = $this->document('SOP A');
        $docB = $this->document('SOP B');
        $article = $this->article(Article::STATUS_TERBIT);
        $article->tags()->attach(Tag::create(['name' => 'PEB']));
        $article->documents()->attach($docA);

        $this->actingAs($this->admin)
            ->put(self::BASE.'/'.$article->id, $this->payload(['title' => 'Prosedur PEB 2026', 'tags' => 'HS, HS', 'document_ids' => [$docB->id]]))
            ->assertRedirect(route('kms.kodifikasi.artikel.show', $article));

        $article->refresh();
        $this->assertSame('Prosedur PEB 2026', $article->title);
        $this->assertSame(Article::STATUS_TERBIT, $article->status, 'Mengubah artikel Terbit tidak mengubah statusnya.');
        $this->assertSame(['HS'], $article->tags->pluck('name')->all());
        $this->assertSame([$docB->id], $article->documents->pluck('id')->all());
        $this->assertDatabaseCount('article_tag', 1);
        $this->assertModelExists(Tag::firstWhere('name', 'PEB'));

        $log = ActivityLog::where('action', 'article.updated')->sole();
        $this->assertStringContainsString('tag/dokumen terkait diperbarui', $log->description);
    }

    public function test_deleting_an_article_keeps_tags_and_documents(): void
    {
        $document = $this->document();
        $article = $this->article();
        $article->tags()->attach($tag = Tag::create(['name' => 'PEB']));
        $article->documents()->attach($document);

        // artikel milik Admin sendiri → kembali ke tab "Artikel Saya"
        $this->actingAs($this->admin)->delete(self::BASE.'/'.$article->id)->assertRedirect(route('kms.kodifikasi.artikel.index', ['tab' => 'saya']));

        $this->assertModelMissing($article);
        $this->assertDatabaseCount('article_tag', 0);
        $this->assertDatabaseCount('article_document', 0);
        $this->assertModelExists($tag);
        $this->assertModelExists($document);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.deleted', 'subject_id' => $article->id]);
    }

    /* ---------------------------------------------------------- alur status */

    public function test_submit_requires_summary_and_content_then_moves_to_waiting(): void
    {
        $incomplete = $this->article(attributes: ['summary' => null]);
        $this->actingAs($this->admin)->post(self::BASE.'/'.$incomplete->id.'/ajukan')->assertSessionHasErrors('status');
        $this->assertSame(Article::STATUS_DRAF, $incomplete->fresh()->status);

        $article = $this->article();
        $this->post(self::BASE.'/'.$article->id.'/ajukan')->assertSessionHasNoErrors();
        $this->assertSame(Article::STATUS_MENUNGGU, $article->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.submitted', 'subject_id' => $article->id]);
    }

    public function test_verifier_publishes_a_waiting_article(): void
    {
        $article = $this->article(Article::STATUS_MENUNGGU);

        $this->actingAs($this->admin)->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'terbit'])->assertSessionHasNoErrors();

        $article->refresh();
        $this->assertSame(Article::STATUS_TERBIT, $article->status);
        $this->assertTrue($article->verifier->is($this->admin));
        $this->assertNotNull($article->published_at);
        $this->assertSame([$article->id], Article::published()->pluck('id')->all());
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.published', 'subject_id' => $article->id]);
    }

    public function test_revision_requires_a_note_and_can_be_resubmitted(): void
    {
        $article = $this->article(Article::STATUS_MENUNGGU);
        $this->actingAs($this->admin);

        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'revisi'])
            ->assertSessionHasErrors(['review_note' => 'Catatan wajib diisi jika meminta revisi atau menolak artikel.']);
        $this->assertSame(Article::STATUS_MENUNGGU, $article->fresh()->status);

        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'revisi', 'review_note' => 'Lengkapi contoh kasus.']);
        $article->refresh();
        $this->assertSame(Article::STATUS_REVISI, $article->status);
        $this->assertSame('Lengkapi contoh kasus.', $article->review_note);
        $this->assertNull($article->published_at);
        $this->get(self::BASE.'/'.$article->id)->assertSee(['Catatan Revisi', 'Lengkapi contoh kasus.']);

        // Jalur perbaikan: ubah lalu ajukan ulang
        $this->put(self::BASE.'/'.$article->id, $this->payload(['content' => 'Langkah yang diperbaiki.']))->assertSessionHasNoErrors();
        $this->post(self::BASE.'/'.$article->id.'/ajukan');
        $this->assertSame(Article::STATUS_MENUNGGU, $article->fresh()->status);
        $this->get(self::BASE.'/'.$article->id)->assertDontSee('Diverifikasi:', false);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.revision_requested', 'subject_id' => $article->id]);
    }

    public function test_rejection_requires_a_note_and_is_final(): void
    {
        $article = $this->article(Article::STATUS_MENUNGGU);
        $this->actingAs($this->admin);

        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'ditolak'])->assertSessionHasErrors('review_note');
        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'ditolak', 'review_note' => 'Duplikat artikel lain.']);

        $this->assertSame(Article::STATUS_DITOLAK, $article->fresh()->status);
        $this->get(self::BASE.'/'.$article->id)->assertOk()->assertSee(['Alasan Penolakan', 'Duplikat artikel lain.']);

        // Final: tidak dapat diubah, diajukan, diterbitkan, atau diverifikasi ulang
        $this->get(self::BASE.'/'.$article->id.'/ubah')->assertForbidden();
        $this->put(self::BASE.'/'.$article->id, $this->payload())->assertForbidden();
        $this->post(self::BASE.'/'.$article->id.'/ajukan')->assertForbidden();
        $this->post(self::BASE.'/'.$article->id.'/terbitkan')->assertForbidden();
        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'terbit'])->assertForbidden();
        $this->assertSame(Article::STATUS_DITOLAK, $article->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'article.rejected', 'subject_id' => $article->id]);
    }

    public function test_admin_can_publish_own_draft_directly_but_transitions_follow_the_status_rules(): void
    {
        $draft = $this->article();
        $this->actingAs($this->admin)->post(self::BASE.'/'.$draft->id.'/terbitkan')->assertSessionHasNoErrors();
        $draft->refresh();
        $this->assertSame(Article::STATUS_TERBIT, $draft->status);
        $this->assertSame($this->admin->id, $draft->verified_by);
        $this->assertNotNull($draft->published_at);

        $incomplete = $this->article(attributes: ['content' => null]);
        $this->post(self::BASE.'/'.$incomplete->id.'/terbitkan')->assertSessionHasErrors('status');

        // Terbitkan langsung hanya dari Draf/Revisi; verifikasi hanya dari Menunggu Verifikasi
        $waiting = $this->article(Article::STATUS_MENUNGGU);
        $this->post(self::BASE.'/'.$waiting->id.'/terbitkan')->assertForbidden();
        $this->post(self::BASE.'/'.$draft->id.'/verifikasi', ['decision' => 'revisi', 'review_note' => 'x'])->assertForbidden();
        $this->post(self::BASE.'/'.$draft->id.'/ajukan')->assertForbidden();
        $this->post(self::BASE.'/'.$waiting->id.'/verifikasi', ['decision' => 'arsip'])->assertSessionHasErrors('decision');
    }

    /* ----------------------------------------------------------- hak akses */

    public function test_pegawai_and_supervisor_only_read_published_articles(): void
    {
        $published = $this->article(Article::STATUS_TERBIT, ['title' => 'Artikel Terbit']);
        $hidden = collect([Article::STATUS_DRAF, Article::STATUS_MENUNGGU, Article::STATUS_REVISI, Article::STATUS_DITOLAK])
            ->map(fn ($status) => $this->article($status, ['title' => "Artikel {$status}"]));

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs($this->user($role));

            $this->get(self::BASE)->assertOk()->assertSee(['Artikel Terbit', 'Tulis Artikel'])->assertDontSee(['Artikel draf', 'Artikel menunggu_verifikasi', 'Artikel revisi', 'Artikel ditolak', 'Perlu Verifikasi']);
            $this->get(self::BASE.'?status=draf')->assertDontSee('Artikel draf');
            // tab khusus Admin diabaikan → kembali ke tab Terbit
            $this->get(self::BASE.'?tab=semua')->assertSee('Artikel Terbit')->assertDontSee('Artikel draf');
            $this->get(self::BASE.'?tab=verifikasi')->assertDontSee('Artikel menunggu_verifikasi');
            $this->get(self::BASE.'/'.$published->id)->assertOk()->assertDontSee(['Keputusan Verifikasi', 'Terbitkan Langsung']);

            foreach ($hidden as $article) {
                $this->get(self::BASE.'/'.$article->id)->assertForbidden();
            }
        }
    }

    /** Sejak K4 (F-07) Pegawai & Supervisor boleh menulis kontribusinya sendiri, tetapi tidak mengelola artikel orang lain */
    public function test_pegawai_and_supervisor_cannot_manage_others_articles_or_verify(): void
    {
        $draft = $this->article();
        $waiting = $this->article(Article::STATUS_MENUNGGU);

        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $this->actingAs($this->user($role));

            $this->get(self::BASE.'/'.$draft->id.'/ubah')->assertForbidden();
            $this->put(self::BASE.'/'.$draft->id, $this->payload())->assertForbidden();
            $this->delete(self::BASE.'/'.$draft->id)->assertForbidden();
            $this->post(self::BASE.'/'.$draft->id.'/ajukan')->assertForbidden();
            $this->post(self::BASE.'/'.$draft->id.'/terbitkan')->assertForbidden();
            $this->post(self::BASE.'/'.$waiting->id.'/verifikasi', ['decision' => 'terbit'])->assertForbidden();
        }

        $this->assertSame(2, Article::count());
        $this->assertSame(Article::STATUS_MENUNGGU, $waiting->fresh()->status);
    }

    public function test_admin_sees_all_statuses_with_filter_and_counts(): void
    {
        $this->article(Article::STATUS_TERBIT, ['title' => 'Artikel Terbit']);
        $this->article(Article::STATUS_MENUNGGU, ['title' => 'Artikel Menunggu']);

        $this->actingAs($this->admin)->get(self::BASE)->assertOk()->assertSee(['Artikel Terbit', 'Tulis Artikel', 'Perlu Verifikasi'])->assertDontSee('Artikel Menunggu');
        $this->get(self::BASE.'?tab=verifikasi')->assertSee('Artikel Menunggu')->assertDontSee('Artikel Terbit');
        $this->get(self::BASE.'?tab=semua')->assertSee(['Artikel Terbit', 'Artikel Menunggu', 'Semua status']);
        // tautan lama ?status=… (mis. dari Beranda) membuka tab Semua dengan filter status
        $this->get(self::BASE.'?status=menunggu_verifikasi')->assertSee('Artikel Menunggu')->assertDontSee('Artikel Terbit');
    }

    public function test_related_documents_still_follow_document_access_rules(): void
    {
        $document = $this->document();
        $article = $this->article(Article::STATUS_TERBIT);
        $article->documents()->attach($document);

        $this->actingAs($this->user(User::ROLE_PEGAWAI));
        $this->get(self::BASE.'/'.$article->id)->assertSee('SOP Pengurusan PEB');
        $this->get('/kms-kodifikasi/dokumen/'.$document->id)->assertOk();
        $this->get('/kms-kodifikasi/dokumen/'.$document->id.'/ubah')->assertForbidden();
    }

    public function test_category_with_articles_cannot_be_deleted(): void
    {
        $this->article();

        $this->actingAs($this->admin)->delete('/kms-kodifikasi/kategori/'.$this->category->id)->assertSessionHasErrors('category');
        $this->assertModelExists($this->category);
    }
}
