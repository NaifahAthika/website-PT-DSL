<?php

namespace Tests\Feature\Kodifikasi;

use App\Models\Category;
use App\Models\Feedback;
use App\Models\KnowledgeArticle as Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** K4 — F-11 Umpan Balik: rating 1–5 + komentar opsional, satu per pengguna per artikel Terbit, rata-rata. */
class UmpanBalikTest extends TestCase
{
    use RefreshDatabase;

    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::create(['name' => 'Ekspor', 'slug' => 'ekspor']);
        $this->article = Article::create([
            'category_id' => $category->id, 'author_id' => $admin->id, 'title' => 'Prosedur Pengajuan PEB', 'type' => 'SOP',
            'summary' => 'Ringkasan', 'content' => 'Isi', 'status' => Article::STATUS_TERBIT, 'published_at' => now(),
        ]);
    }

    private function url(?Article $article = null): string
    {
        return '/kms-kodifikasi/artikel/'.($article ?? $this->article)->id.'/umpan-balik';
    }

    public function test_user_rates_and_comments_then_updates_the_same_feedback(): void
    {
        $rina = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        $this->actingAs($rina)->post($this->url(), ['rating' => 4, 'comment' => 'Membantu.'])->assertSessionHasNoErrors();
        $this->post($this->url(), ['rating' => 5, 'comment' => 'Sangat membantu.'])->assertSessionHasNoErrors();

        $feedback = Feedback::sole();
        $this->assertSame(5, $feedback->rating);
        $this->assertSame('Sangat membantu.', $feedback->comment);
        $this->assertTrue($feedback->user->is($rina));
        $this->assertTrue($feedback->article->is($this->article));
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.created', 'user_id' => $rina->id, 'subject_id' => $this->article->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.updated', 'user_id' => $rina->id, 'subject_id' => $this->article->id]);

        $this->get('/kms-kodifikasi/artikel/'.$this->article->id)->assertSee(['Perbarui Umpan Balik', 'Sangat membantu.', $rina->name]);
    }

    public function test_rating_must_be_an_integer_between_one_and_five(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([0, 6, -1, 'lima', 3.5, null] as $rating) {
            $this->post($this->url(), ['rating' => $rating])->assertSessionHasErrors('rating');
        }
        $this->post($this->url(), ['rating' => 3, 'comment' => str_repeat('a', 1001)])->assertSessionHasErrors('comment');
        $this->post($this->url(), ['rating' => 1])->assertSessionHasNoErrors(); // komentar opsional

        $this->assertSame(1, Feedback::count());
    }

    public function test_feedback_on_unpublished_articles_is_rejected(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PEGAWAI]);

        foreach ([Article::STATUS_DRAF, Article::STATUS_MENUNGGU, Article::STATUS_REVISI, Article::STATUS_DITOLAK] as $status) {
            $article = $this->article->replicate()->fill(['status' => $status, 'author_id' => $user->id]);
            $article->save();

            // walaupun penulisnya sendiri yang dapat melihat artikel itu
            $this->actingAs($user)->post($this->url($article), ['rating' => 5])->assertForbidden();
        }

        $this->assertSame(0, Feedback::count());
    }

    public function test_user_id_cannot_be_forged_and_others_feedback_is_untouched(): void
    {
        $rina = User::factory()->create();
        $dimas = User::factory()->create();
        Feedback::create(['article_id' => $this->article->id, 'user_id' => $dimas->id, 'rating' => 2, 'comment' => 'Kurang jelas.']);

        $this->actingAs($rina)->post($this->url(), ['rating' => 5, 'user_id' => $dimas->id, 'article_id' => 999])->assertSessionHasNoErrors();

        $this->assertSame(2, Feedback::where('user_id', $dimas->id)->value('rating'), 'Umpan balik Dimas tidak berubah.');
        $this->assertSame(5, Feedback::where('user_id', $rina->id)->value('rating'));
        $this->assertSame($this->article->id, Feedback::where('user_id', $rina->id)->value('article_id'));
    }

    public function test_average_and_count_are_shown(): void
    {
        foreach ([5, 4, 4] as $rating) {
            Feedback::create(['article_id' => $this->article->id, 'user_id' => User::factory()->create()->id, 'rating' => $rating]);
        }

        $this->actingAs(User::factory()->create())->get('/kms-kodifikasi/artikel/'.$this->article->id)
            ->assertSee('4,3</span>/5', false)->assertSee('3 penilaian');
    }

    public function test_article_without_feedback_shows_an_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/kms-kodifikasi/artikel/'.$this->article->id)
            ->assertSee(['Belum ada penilaian', 'Belum ada umpan balik untuk artikel ini.']);
    }
}
