<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * K4 — F-07 Kontribusi Pegawai: menulis artikel sebagai Draf, Kontribusi Saya, catatan revisi,
 * perbaikan & pengajuan ulang. Verifikasi/penerbitan tetap khusus Admin.
 */
class KontribusiTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Koordinasi Jadwal Stuffing', 'type' => 'Panduan Kerja', 'category_id' => $this->category->id,
            'summary' => 'Cara koordinasi stuffing dengan depo.', 'content' => '1. Hubungi depo H-1.', ...$overrides,
        ];
    }

    private function contribution(User $author, string $status = Article::STATUS_DRAF, array $attributes = []): Article
    {
        return Article::create([...$this->payload(), 'author_id' => $author->id, 'status' => $status, ...$attributes]);
    }

    public function test_pegawai_and_supervisor_write_contributions_as_draft_with_themselves_as_author(): void
    {
        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(self::BASE.'/baru')->assertOk()->assertSee('Artikel Saya');

            $this->post(self::BASE, $this->payload(['title' => "Kontribusi {$role}", 'author_id' => $this->admin->id, 'status' => 'terbit', 'tags' => 'depo']))
                ->assertSessionHasNoErrors();

            $article = Article::where('title', "Kontribusi {$role}")->sole();
            $this->assertSame($user->id, $article->author_id, 'Penulis selalu pengguna yang login.');
            $this->assertSame(Article::STATUS_DRAF, $article->status);
            $this->assertDatabaseHas('activity_logs', ['action' => 'article.created', 'subject_id' => $article->id, 'user_id' => $user->id]);
        }
    }

    public function test_my_contributions_lists_only_own_articles_in_all_statuses(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $dimas = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $this->contribution($rina, Article::STATUS_DRAF, ['title' => 'Draf Rina']);
        $this->contribution($rina, Article::STATUS_REVISI, ['title' => 'Revisi Rina', 'review_note' => 'Lengkapi contoh kasus.']);
        $this->contribution($rina, Article::STATUS_DITOLAK, ['title' => 'Ditolak Rina', 'review_note' => 'Duplikat.']);
        $this->contribution($dimas, Article::STATUS_DRAF, ['title' => 'Draf Dimas']);

        // Kontribusi Saya = tab "Artikel Saya"; URL lama dialihkan beserta filternya
        $this->actingAs($rina)->get('/kms-kodifikasi/kontribusi?status=revisi')
            ->assertRedirect(route('kms.kodifikasi.artikel.index', ['tab' => 'saya', 'status' => 'revisi']));

        $mine = '/kms-kodifikasi/artikel?tab=saya';
        $this->get($mine)->assertOk()
            ->assertSee(['Draf Rina', 'Revisi Rina', 'Catatan: Lengkapi contoh kasus.', 'Ditolak Rina', 'Alasan: Duplikat.'])
            ->assertDontSee('Draf Dimas');

        $this->get($mine.'&status=revisi')->assertSee('Revisi Rina')->assertDontSee('Draf Rina');
        $this->get($mine.'&q=Ditolak')->assertSee('Ditolak Rina')->assertDontSee('Revisi Rina');
        $this->get($mine.'&status=bukan-status')->assertOk()->assertSee('Draf Rina'); // parameter tidak valid diabaikan
    }

    public function test_pegawai_cannot_open_other_users_internal_articles(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $dimas = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $draft = $this->contribution($dimas);
        $waiting = $this->contribution($dimas, Article::STATUS_MENUNGGU);

        $this->actingAs($rina);
        $this->get(self::BASE.'/'.$draft->id)->assertForbidden();
        $this->get(self::BASE.'/'.$waiting->id)->assertForbidden();
        $this->get(self::BASE.'/'.$draft->id.'/ubah')->assertForbidden();
        $this->put(self::BASE.'/'.$draft->id, $this->payload())->assertForbidden();
        $this->delete(self::BASE.'/'.$draft->id)->assertForbidden();
        $this->post(self::BASE.'/'.$draft->id.'/ajukan')->assertForbidden();
    }

    public function test_author_fixes_a_revision_sees_the_note_and_resubmits(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $article = $this->contribution($rina);

        $this->actingAs($rina)->post(self::BASE.'/'.$article->id.'/ajukan')->assertSessionHasNoErrors();
        $this->assertSame(Article::STATUS_MENUNGGU, $article->fresh()->status);

        // Saat menunggu verifikasi, penulis tidak dapat mengubah
        $this->get(self::BASE.'/'.$article->id)->assertOk()->assertSee('sedang menunggu verifikasi');
        $this->put(self::BASE.'/'.$article->id, $this->payload())->assertForbidden();

        // Knowledge Manager meminta revisi
        $this->actingAs($this->admin)->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'revisi', 'review_note' => 'Tambahkan contoh kasus.']);

        $this->actingAs($rina)->get(self::BASE.'/'.$article->id)->assertOk()->assertSee(['Catatan Revisi', 'Tambahkan contoh kasus.', 'Ajukan Verifikasi']);
        $this->put(self::BASE.'/'.$article->id, $this->payload(['content' => '1. Hubungi depo H-1. Contoh: kasus depo Semarang.', 'author_id' => $this->admin->id]))
            ->assertRedirect(route('kms.kodifikasi.artikel.show', $article));
        $this->assertSame($rina->id, $article->fresh()->author_id);
        $this->assertSame(Article::STATUS_REVISI, $article->fresh()->status, 'Mengubah tidak mengubah status.');

        $this->post(self::BASE.'/'.$article->id.'/ajukan')->assertSessionHasNoErrors();
        $this->assertSame(Article::STATUS_MENUNGGU, $article->fresh()->status);
        $this->assertSame(
            ['article.submitted', 'article.revision_requested', 'article.updated', 'article.submitted'],
            ActivityLog::orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_contributors_cannot_publish_or_verify_their_own_articles(): void
    {
        foreach ([User::ROLE_PEGAWAI, User::ROLE_SUPERVISOR] as $role) {
            $author = User::factory()->create(['role' => $role]);
            $draft = $this->contribution($author);
            $waiting = $this->contribution($author, Article::STATUS_MENUNGGU);

            $this->actingAs($author);
            $this->post(self::BASE.'/'.$draft->id.'/terbitkan')->assertForbidden();
            $this->post(self::BASE.'/'.$waiting->id.'/verifikasi', ['decision' => 'terbit'])->assertForbidden();
            $this->get(self::BASE.'/'.$draft->id)->assertDontSee(['Terbitkan Langsung', 'Keputusan Verifikasi']);

            $this->assertSame(Article::STATUS_DRAF, $draft->fresh()->status);
            $this->assertSame(Article::STATUS_MENUNGGU, $waiting->fresh()->status);
        }
    }

    public function test_author_can_delete_own_draft_only_and_rejected_stays_final(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $draft = $this->contribution($rina);
        $revision = $this->contribution($rina, Article::STATUS_REVISI);
        $rejected = $this->contribution($rina, Article::STATUS_DITOLAK, ['review_note' => 'Tidak relevan.']);

        $this->actingAs($rina);
        $this->delete(self::BASE.'/'.$revision->id)->assertForbidden();
        $this->delete(self::BASE.'/'.$draft->id)->assertRedirect(route('kms.kodifikasi.artikel.index', ['tab' => 'saya']));
        $this->assertModelMissing($draft);

        $this->get(self::BASE.'/'.$rejected->id)->assertOk()->assertSee('Alasan Penolakan');
        $this->put(self::BASE.'/'.$rejected->id, $this->payload())->assertForbidden();
        $this->post(self::BASE.'/'.$rejected->id.'/ajukan')->assertForbidden();
    }

    public function test_admin_verifies_a_contribution_and_it_becomes_readable_by_everyone(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);
        $article = $this->contribution($rina, Article::STATUS_MENUNGGU);

        $this->actingAs($this->admin)->get('/kms-kodifikasi/artikel?status=menunggu_verifikasi')->assertSee('Koordinasi Jadwal Stuffing');
        $this->post(self::BASE.'/'.$article->id.'/verifikasi', ['decision' => 'terbit']);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_PEGAWAI]))
            ->get(self::BASE)->assertSee('Koordinasi Jadwal Stuffing');
        $this->assertSame($rina->id, $article->fresh()->author_id);
        $this->assertSame($this->admin->id, $article->fresh()->verified_by);
    }
}
