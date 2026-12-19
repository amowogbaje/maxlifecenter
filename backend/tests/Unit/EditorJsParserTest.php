<?php

use App\Helpers\EditorJsParser;

it('returns an empty string for an empty document', function () {
    expect(EditorJsParser::parse([]))->toBe('');
});

it('renders headers, paragraphs and clamps the header level', function () {
    $html = EditorJsParser::parse(['blocks' => [
        ['type' => 'header', 'data' => ['text' => 'Hi', 'level' => 9]],
        ['type' => 'paragraph', 'data' => ['text' => 'Some <b>bold</b> text']],
    ]]);

    expect($html)->toBe('<h6>Hi</h6><p>Some <b>bold</b> text</p>');
});

it('strips scripts, event handlers and javascript: links', function () {
    $html = EditorJsParser::parse(['blocks' => [
        ['type' => 'paragraph', 'data' => ['text' => '<script>x()</script><a href="javascript:x()" onclick="y()">l</a>']],
    ]]);

    expect($html)->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');
});

it('handles both v1 and v2 list item formats', function () {
    expect(EditorJsParser::flattenListItems(['one', ['content' => 'two', 'items' => [['content' => 'three']]]]))
        ->toBe(['one', 'two', 'three']);
});

it('ignores blocks with missing data instead of throwing', function () {
    $html = EditorJsParser::parse(['blocks' => [
        ['type' => 'paragraph'],
        ['type' => 'checklist', 'data' => ['items' => [['text' => 'a']]]],
        ['type' => 'unknown-type', 'data' => []],
    ]]);

    expect($html)->toContain('<p></p>')->toContain('disabled> a');
});
