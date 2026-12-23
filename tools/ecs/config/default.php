<?php

declare(strict_types=1);

use Contao\EasyCodingStandard\Fixer\CommentLengthFixer;
use Contao\EasyCodingStandard\Set\SetList;
use Markocupic\EasyCodingStandard\Set\SetList as MarkocupicSetList;
use PhpCsFixer\Fixer\Comment\HeaderCommentFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;
use Symplify\EasyCodingStandard\ValueObject\Option;

return ECSConfig::configure()
    ->withSets([SetList::CONTAO, MarkocupicSetList::MARKOCUPIC])
    ->withPaths([
        __DIR__.'/../../../src',
        __DIR__.'/../../../tests',
    ])
    ->withSkip([
        CommentLengthFixer::class,
    ])
    ->withRootFiles()
    ->withParallel()
    ->withSpacing(Option::INDENTATION_SPACES, "\n")
    ->withConfiguredRule(HeaderCommentFixer::class, [
        'header' => "This file is part of Zugferd.\n\n(c) Marko Cupic <m.cupic@gmx.ch>\n@license MIT\nFor the full copyright and license information,\nplease view the LICENSE file that was distributed with this source code.\n@link https://github.com/markocupic/zugferd",
    ])
    ->withCache(sys_get_temp_dir().'/ecs/markocupic/zugferd')
;
