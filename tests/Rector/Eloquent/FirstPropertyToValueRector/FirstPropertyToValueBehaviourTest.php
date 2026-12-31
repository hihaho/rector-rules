<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector;

use Closure;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Throwable;

/** Runs the code before and after the rule against a real database. */
#[RequiresPhpExtension('pdo_sqlite')]
final class FirstPropertyToValueBehaviourTest extends TestCase
{
    protected function setUp(): void
    {
        $database = new Manager();
        $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $database->bootEloquent();
        Model::shouldBeStrict();

        $connection = $database->getConnection();
        $connection->getSchemaBuilder()->create('articles', static function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->string('status');
            $table->json('options');
            $table->timestamp('published_at');
        });
        $row = ['status' => 'draft', 'options' => '{"color":"red"}', 'published_at' => '2030-01-01 12:00:00'];
        $connection->table('articles')->insert([['title' => 'First', ...$row], ['title' => null, ...$row]]);
    }

    protected function tearDown(): void
    {
        Model::shouldBeStrict(false);
        Model::unsetConnectionResolver();
        Model::clearBootedModels();
    }

    #[DataProvider('provideReads')]
    public function test_both_forms_give_the_same_result(Closure $before, Closure $after): void
    {
        $this->assertEquals($this->resultOf($before), $this->resultOf($after));
    }

    /** @return Iterator<string, array{Closure(): mixed, Closure(): mixed}> */
    public static function provideReads(): Iterator
    {
        yield 'plain column' => [static fn (): mixed => Article::query()->first()?->title, static fn (): mixed => Article::query()->value('title')];
        yield 'enum cast' => [static fn (): mixed => Article::query()->first()?->status, static fn (): mixed => Article::query()->value('status')];
        yield 'collection cast' => [static fn (): mixed => Article::query()->first()?->options, static fn (): mixed => Article::query()->value('options')];
        yield 'date cast' => [static fn (): mixed => Article::query()->first()?->published_at, static fn (): mixed => Article::query()->value('published_at')];
        yield 'null column' => [static fn (): mixed => Article::query()->whereKey(2)->first()?->title, static fn (): mixed => Article::query()->whereKey(2)->value('title')];
        yield 'no row' => [static fn (): mixed => Article::query()->whereKey(9)->first()?->title, static fn (): mixed => Article::query()->whereKey(9)->value('title')];
        yield 'firstOrFail' => [static fn (): mixed => Article::query()->firstOrFail()->title, static fn (): mixed => Article::query()->valueOrFail('title')];
        yield 'firstOrFail without a row' => [static fn (): mixed => Article::query()->whereKey(9)->firstOrFail()->title, static fn (): mixed => Article::query()->whereKey(9)->valueOrFail('title')];
        yield 'sole' => [static fn (): mixed => Article::query()->whereKey(1)->sole()->title, static fn (): mixed => Article::query()->whereKey(1)->soleValue('title')];
        yield 'sole without a row' => [static fn (): mixed => Article::query()->whereKey(9)->sole()->title, static fn (): mixed => Article::query()->whereKey(9)->soleValue('title')];
        yield 'sole with two rows' => [static fn (): mixed => Article::query()->sole()->title, static fn (): mixed => Article::query()->soleValue('title')];
    }

    /** @param Closure(): mixed $read */
    private function resultOf(Closure $read): mixed
    {
        try {
            return $read();
        } catch (Throwable $throwable) {
            return [$throwable::class, $throwable->getMessage()];
        }
    }
}
