<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\Feedback;
use App\Models\Glossary;
use App\Models\KnowledgeArticle;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * K1 — fondasi database Modul Kodifikasi: struktur tabel sesuai ERD Gabungan (+ usulan Tahap 2),
 * relasi Eloquent, unique constraint, dan aturan penghapusan (restrict / cascade).
 * Berjalan di SQLite in-memory (phpunit.xml), bukan MySQL lokal.
 */
class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: tes ini membuat & menghapus data, jangan pernah berjalan di MySQL lokal
        $this->assertSame('sqlite', DB::connection()->getDriverName());
    }

    private function category(string $name = 'Ekspor', ?Category $parent = null): Category
    {
        return Category::create(['name' => $name, 'slug' => str($name)->slug(), 'parent_id' => $parent?->id]);
    }

    private function document(User $by, Category $category, string $title = 'SOP Pengurusan PEB'): Document
    {
        $document = Document::create([
            'category_id' => $category->id, 'uploaded_by' => $by->id, 'title' => $title, 'doc_type' => 'SOP',
        ]);
        $document->versions()->create([
            'uploaded_by' => $by->id, 'version_number' => 1, 'file_path' => 'kodifikasi/dokumen/1/v1.pdf',
            'original_name' => 'sop-peb.pdf', 'mime_type' => 'application/pdf', 'size' => 1200000, 'change_note' => 'Versi awal.',
        ]);

        return $document;
    }

    private function article(User $author, Category $category, array $attributes = []): KnowledgeArticle
    {
        return KnowledgeArticle::create([
            'category_id' => $category->id, 'author_id' => $author->id,
            'title' => 'Prosedur Pengajuan PEB', 'type' => 'SOP', ...$attributes,
        ]);
    }

    private function assertDatabaseRejects(callable $action): void
    {
        try {
            $action();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Database seharusnya menolak operasi ini.');
    }

    public function test_kodifikasi_tables_have_the_planned_columns(): void
    {
        $columns = [
            'categories' => ['id', 'parent_id', 'name', 'slug', 'description', 'created_at', 'updated_at'],
            'documents' => ['id', 'category_id', 'uploaded_by', 'title', 'doc_type', 'description', 'current_version', 'created_at', 'updated_at'],
            'document_versions' => ['id', 'document_id', 'uploaded_by', 'version_number', 'file_path', 'original_name', 'mime_type', 'size', 'change_note', 'created_at'],
            'knowledge_articles' => ['id', 'category_id', 'author_id', 'verified_by', 'title', 'type', 'summary', 'content', 'problem_solution', 'status', 'review_note', 'view_count', 'published_at', 'created_at', 'updated_at'],
            'tags' => ['id', 'name'],
            'article_tag' => ['article_id', 'tag_id'],
            'article_document' => ['article_id', 'document_id'],
            'glossaries' => ['id', 'term', 'definition'],
            'feedbacks' => ['id', 'article_id', 'user_id', 'rating', 'comment', 'created_at', 'updated_at'],
            'activity_logs' => ['id', 'user_id', 'action', 'subject_type', 'subject_id', 'description', 'created_at'],
        ];

        foreach ($columns as $table => $expected) {
            $this->assertTrue(Schema::hasColumns($table, $expected), "Kolom tabel {$table} tidak sesuai rancangan.");
        }

        $this->assertFalse(Schema::hasColumn('documents', 'status'), 'Dokumen sengaja tanpa status (keputusan B-04).');
        $this->assertFalse(Schema::hasColumn('activity_logs', 'updated_at'));
    }

    public function test_categories_are_hierarchical_and_cannot_be_deleted_while_in_use(): void
    {
        $ekspor = $this->category('Ekspor');
        $peb = $this->category('PEB', $ekspor);

        $this->assertTrue($peb->parent->is($ekspor));
        $this->assertTrue($ekspor->children->contains($peb));

        // Induk yang masih punya sub-kategori tidak bisa dihapus
        $this->assertDatabaseRejects(fn () => $ekspor->delete());

        // Kategori yang masih berisi dokumen tidak bisa dihapus
        $this->document(User::factory()->create(), $peb);
        $this->assertDatabaseRejects(fn () => $peb->delete());

        $this->assertDatabaseRejects(fn () => $this->category('Ekspor Duplikat')->update(['slug' => 'ekspor']));
    }

    public function test_document_versions_track_the_current_version_and_numbers_are_unique(): void
    {
        $admin = User::factory()->create();
        $document = $this->document($admin, $this->category());

        $document->versions()->create([
            'uploaded_by' => $admin->id, 'version_number' => 2, 'file_path' => 'kodifikasi/dokumen/1/v2.pdf',
            'original_name' => 'sop-peb-rev.pdf', 'mime_type' => 'application/pdf', 'size' => 1300000, 'change_note' => 'Penyesuaian alur.',
        ]);
        $document->update(['current_version' => 2]);

        $document->refresh();
        $this->assertSame(2, $document->current_version);
        $this->assertSame(2, $document->currentVersion->version_number);
        $this->assertSame([2, 1], $document->versions()->orderByDesc('version_number')->pluck('version_number')->all());
        $this->assertTrue($document->currentVersion->uploader->is($admin));

        // Nomor versi yang sama untuk dokumen yang sama ditolak
        $this->assertDatabaseRejects(fn () => $document->versions()->create([
            'uploaded_by' => $admin->id, 'version_number' => 2, 'file_path' => 'x.pdf',
            'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'size' => 1,
        ]));
    }

    public function test_deleting_a_document_removes_its_versions_and_related_article_links(): void
    {
        $user = User::factory()->create();
        $category = $this->category();
        $document = $this->document($user, $category);
        $article = $this->article($user, $category);
        $article->documents()->attach($document);

        $document->delete();

        $this->assertDatabaseCount('document_versions', 0);
        $this->assertDatabaseCount('article_document', 0);
        $this->assertModelExists($article);
    }

    public function test_article_template_relations_defaults_and_published_scope(): void
    {
        $author = User::factory()->create();
        $verifier = User::factory()->create();
        $category = $this->category();
        $document = $this->document($author, $category);

        $draft = $this->article($author, $category, ['summary' => 'Ringkasan', 'content' => '1. Langkah pertama']);
        $published = $this->article($author, $category, [
            'title' => 'Penanganan PEB Ditolak', 'type' => 'Troubleshooting', 'problem_solution' => 'Perbaiki data HS.',
            'status' => KnowledgeArticle::STATUS_TERBIT, 'verified_by' => $verifier->id, 'published_at' => now(),
        ]);
        $published->tags()->attach([Tag::create(['name' => 'PEB'])->id, Tag::create(['name' => 'HS'])->id]);
        $published->documents()->attach($document);

        $draft->refresh();
        $this->assertSame(KnowledgeArticle::STATUS_DRAF, $draft->status);
        $this->assertSame(0, $draft->view_count);
        $this->assertNull($draft->verified_by);
        $this->assertNull($draft->problem_solution);

        $this->assertTrue($published->author->is($author));
        $this->assertTrue($published->verifier->is($verifier));
        $this->assertTrue($published->category->is($category));
        $this->assertEqualsCanonicalizing(['PEB', 'HS'], $published->tags->pluck('name')->all());
        $this->assertTrue($published->documents->first()->is($document));
        $this->assertTrue($document->articles->first()->is($published));

        $this->assertSame([$published->id], KnowledgeArticle::published()->pluck('id')->all());
    }

    public function test_deleting_an_article_removes_its_tag_links_and_feedbacks_but_keeps_tags(): void
    {
        $user = User::factory()->create();
        $article = $this->article($user, $this->category());
        $tag = Tag::create(['name' => 'PEB']);
        $article->tags()->attach($tag);
        $article->feedbacks()->create(['user_id' => $user->id, 'rating' => 5]);

        $article->delete();

        $this->assertDatabaseCount('article_tag', 0);
        $this->assertDatabaseCount('feedbacks', 0);
        $this->assertModelExists($tag);
    }

    public function test_feedback_is_one_per_user_per_article_and_can_be_updated(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $article = $this->article($author, $this->category(), ['status' => KnowledgeArticle::STATUS_TERBIT]);

        $feedback = Feedback::updateOrCreate(['article_id' => $article->id, 'user_id' => $reader->id], ['rating' => 4, 'comment' => 'Membantu.']);
        Feedback::updateOrCreate(['article_id' => $article->id, 'user_id' => $reader->id], ['rating' => 5]);

        $this->assertDatabaseCount('feedbacks', 1);
        $this->assertSame(5, $feedback->fresh()->rating);
        $this->assertTrue($feedback->article->is($article));
        $this->assertTrue($feedback->user->is($reader));

        $this->assertDatabaseRejects(fn () => Feedback::create(['article_id' => $article->id, 'user_id' => $reader->id, 'rating' => 3]));
    }

    public function test_users_with_repository_records_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $this->document($user, $this->category());

        // Pengguna dinonaktifkan, bukan dihapus (keputusan A-02); database ikut menjaga
        $this->assertDatabaseRejects(fn () => $user->delete());
    }

    public function test_activity_log_survives_deletion_of_its_subject(): void
    {
        $admin = User::factory()->create();
        $document = $this->document($admin, $this->category());

        $log = ActivityLog::create([
            'user_id' => $admin->id, 'action' => 'document.uploaded',
            'subject_type' => $document->getMorphClass(), 'subject_id' => $document->id,
            'description' => 'Mengunggah dokumen "SOP Pengurusan PEB" versi 1',
        ]);

        $this->assertNotNull($log->created_at);
        $this->assertTrue($log->subject->is($document));
        $this->assertTrue($log->user->is($admin));

        $document->delete();

        $log->refresh();
        $this->assertNull($log->subject);
        $this->assertSame('Mengunggah dokumen "SOP Pengurusan PEB" versi 1', $log->description);
    }

    public function test_glossary_terms_and_tag_names_are_unique(): void
    {
        Glossary::create(['term' => 'Bill of Lading (B/L)', 'definition' => 'Dokumen pengangkutan barang melalui laut.']);
        Tag::create(['name' => 'PEB']);

        $this->assertDatabaseRejects(fn () => Glossary::create(['term' => 'Bill of Lading (B/L)', 'definition' => 'Duplikat.']));
        $this->assertDatabaseRejects(fn () => Tag::create(['name' => 'PEB']));
    }
}
