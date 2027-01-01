<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Source\PostModel;

function loadSeveralRelations(PostModel $post): void
{
    $post->load('comments', 'author');
    $post->loadMissing('author', 'comments.author', 'unknown');
    $post->loadCount(PostModel::COMMENTS, 'author');
    PostModel::with('unknown', 'comments');
}
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Source\CommentModel;
use Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Source\PostModel;

function loadSeveralRelations(PostModel $post): void
{
    $post->load(PostModel::COMMENTS, PostModel::AUTHOR);
    $post->loadMissing(PostModel::AUTHOR, PostModel::COMMENTS . '.' . CommentModel::AUTHOR, 'unknown');
    $post->loadCount(PostModel::COMMENTS, PostModel::AUTHOR);
    PostModel::with('unknown', PostModel::COMMENTS);
}
