<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\RelationNameToClassConstantRector\Source\PostModel;

function setAuthor(PostModel $post): void
{
    // The second argument is the value, not a relation name.
    $post->setRelation(PostModel::AUTHOR, 'comments');
    PostModel::with(PostModel::COMMENTS, callback: 'author');
}
