<?php

use LaravelGitAi\Enums\CommitType;

describe('CommitType', function () {

    it('has all conventional commit types', function () {
        $expectedTypes = ['feat', 'fix', 'docs', 'style', 'refactor', 'perf', 'test', 'build', 'ci', 'chore', 'revert'];

        expect(CommitType::values())->toBe($expectedTypes);
    });

    it('returns correct description for each type', function (CommitType $type) {
        expect($type->description())->toBeString()->not->toBeEmpty();
    })->with(CommitType::cases());

    it('returns correct emoji for each type', function (CommitType $type) {
        expect($type->emoji())->toBeString()->not->toBeEmpty();
    })->with(CommitType::cases());

    it('returns correct label for each type', function (CommitType $type) {
        expect($type->label())->toBeString()->not->toBeEmpty();
    })->with(CommitType::cases());

    it('generates prompt description with all types', function () {
        $promptDescription = CommitType::toPromptDescription();

        foreach (CommitType::cases() as $type) {
            expect($promptDescription)->toContain($type->value);
        }
    });

    it('can be created from valid string values', function (string $value) {
        $type = CommitType::from($value);

        expect($type)->toBeInstanceOf(CommitType::class);
        expect($type->value)->toBe($value);
    })->with(['feat', 'fix', 'docs', 'style', 'refactor', 'perf', 'test', 'build', 'ci', 'chore', 'revert']);

    it('throws error for invalid string value', function () {
        CommitType::from('invalid');
    })->throws(ValueError::class);

    it('returns null with tryFrom for invalid value', function () {
        expect(CommitType::tryFrom('invalid'))->toBeNull();
    });

    it('maps feat to Features label', function () {
        expect(CommitType::Feat->label())->toBe('Features');
    });

    it('maps fix to Bug Fixes label', function () {
        expect(CommitType::Fix->label())->toBe('Bug Fixes');
    });

});
