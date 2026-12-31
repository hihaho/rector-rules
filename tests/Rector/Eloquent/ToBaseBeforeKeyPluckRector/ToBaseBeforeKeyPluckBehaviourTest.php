<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector;

use ArrayObject;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/** Runs the code before and after the rule against a real database. */
#[RequiresPhpExtension('pdo_sqlite')]
final class ToBaseBeforeKeyPluckBehaviourTest extends TestCase
{
    private Manager $database;

    protected function setUp(): void
    {
        $this->database = new Manager();
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->database->setEventDispatcher(new Dispatcher());
        $this->database->bootEloquent();

        $schema = $this->database->getConnection()->getSchemaBuilder();
        $schema->create('articles', static function (Blueprint $table): void {
            $table->id();
        });
        $this->database->getConnection()->table('articles')->insert([['id' => 1], ['id' => 2]]);
    }

    protected function tearDown(): void
    {
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        Model::clearBootedModels();
    }

    public function test_the_keys_are_the_same_without_building_models(): void
    {
        /** @var ArrayObject<int, Article> $retrieved */
        $retrieved = new ArrayObject();
        Article::retrieved(static function (Article $article) use ($retrieved): void {
            $retrieved->append($article);
        });

        $this->assertSame([1, 2], Article::query()->toBase()->pluck('id')->all());
        $this->assertCount(0, $retrieved);

        $this->assertSame([1, 2], Article::query()->pluck('id')->all());
        $this->assertCount(2, $retrieved);
    }

    /** The rule cannot see the driver, so the docs say not to register it for one like this. */
    public function test_a_driver_that_returns_strings_gives_other_keys(): void
    {
        $this->database->getConnection()->getPdo()->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);

        $this->assertSame([1, 2], Article::query()->pluck('id')->all());
        $this->assertSame(['1', '2'], Article::query()->toBase()->pluck('id')->all());
    }
}
