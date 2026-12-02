<?php

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 *
 * @return array<string, array{    // Import name as key, description of the imported file as value
 *     path: string,               // Logical, relative or absolute path to the file
 *     type?: 'js'|'css'|'json',   // Type of the file, defaults to 'js'
 *     entrypoint?: bool,          // Whether the file is an entrypoint, for 'js' only
 * }|array{
 *     version: string,            // Version of the remote package
 *     package_specifier?: string, // Remote "package-name/path" specifier, defaults to the import name
 *     type?: 'js'|'css'|'json',
 *     entrypoint?: bool,
 *     esm?: bool,                 // Whether jsDelivr's ESM build is used, defaults to true
 * }>
 */
return [
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
    '@tiptap/core' => ['version' => '3.35.1'],
    '@tiptap/core/jsx-runtime' => ['version' => '3.35.1'],
    '@tiptap/extension-blockquote' => ['version' => '3.35.1'],
    '@tiptap/extension-bold' => ['version' => '3.35.1'],
    '@tiptap/extension-code' => ['version' => '3.35.1'],
    '@tiptap/extension-code-block' => ['version' => '3.35.1'],
    '@tiptap/extension-document' => ['version' => '3.35.1'],
    '@tiptap/extension-hard-break' => ['version' => '3.35.1'],
    '@tiptap/extension-heading' => ['version' => '3.35.1'],
    '@tiptap/extension-horizontal-rule' => ['version' => '3.35.1'],
    '@tiptap/extension-image' => ['version' => '3.35.1'],
    '@tiptap/extension-italic' => ['version' => '3.35.1'],
    '@tiptap/extension-link' => ['version' => '3.35.1'],
    '@tiptap/extension-list' => ['version' => '3.35.1'],
    '@tiptap/extension-paragraph' => ['version' => '3.35.1'],
    '@tiptap/extension-placeholder' => ['version' => '3.35.1'],
    '@tiptap/extension-strike' => ['version' => '3.35.1'],
    '@tiptap/extension-text' => ['version' => '3.35.1'],
    '@tiptap/extension-underline' => ['version' => '3.35.1'],
    '@tiptap/extensions' => ['version' => '3.35.1'],
    '@tiptap/pm/commands' => ['version' => '3.35.1'],
    '@tiptap/pm/dropcursor' => ['version' => '3.35.1'],
    '@tiptap/pm/gapcursor' => ['version' => '3.35.1'],
    '@tiptap/pm/history' => ['version' => '3.35.1'],
    '@tiptap/pm/keymap' => ['version' => '3.35.1'],
    '@tiptap/pm/model' => ['version' => '3.35.1'],
    '@tiptap/pm/schema-list' => ['version' => '3.35.1'],
    '@tiptap/pm/state' => ['version' => '3.35.1'],
    '@tiptap/pm/transform' => ['version' => '3.35.1'],
    '@tiptap/pm/view' => ['version' => '3.35.1'],
    '@tiptap/starter-kit' => ['version' => '3.35.1'],
    '@zxcvbn-ts/core' => ['version' => '4.3.0'],
    '@zxcvbn-ts/dictionary-compression/decompress' => ['version' => '3.0.1'],
    '@zxcvbn-ts/language-common' => ['version' => '4.2.0'],
    '@zxcvbn-ts/language-de' => ['version' => '4.1.2'],
    '@zxcvbn-ts/language-en' => ['version' => '4.1.2'],
    '@zxcvbn-ts/language-es-es' => ['version' => '4.1.3'],
    '@zxcvbn-ts/language-fr' => ['version' => '4.1.3'],
    '@zxcvbn-ts/language-it' => ['version' => '4.1.2'],
    '@zxcvbn-ts/language-nl-be' => ['version' => '4.1.2'],
    '@zxcvbn-ts/language-pl' => ['version' => '4.1.2'],
    '@zxcvbn-ts/language-pt-br' => ['version' => '4.1.2'],
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
    'fastest-levenshtein' => ['version' => '1.0.16'],
    'linkifyjs' => ['version' => '4.4.0'],
    'orderedmap' => ['version' => '2.1.1'],
    'pdfjs-dist/build/pdf.min.mjs' => ['version' => '6.5.438'],
    'pdfjs-dist/build/pdf.worker.min.mjs' => ['version' => '6.5.438'],
    'prosemirror-commands' => ['version' => '1.7.2'],
    'prosemirror-dropcursor' => ['version' => '1.8.4'],
    'prosemirror-gapcursor' => ['version' => '1.4.1'],
    'prosemirror-gapcursor/style/gapcursor.min.css' => ['version' => '1.4.1', 'type' => 'css'],
    'prosemirror-history' => ['version' => '1.5.2'],
    'prosemirror-keymap' => ['version' => '1.2.3'],
    'prosemirror-model' => ['version' => '1.25.13'],
    'prosemirror-schema-list' => ['version' => '1.6.1'],
    'prosemirror-state' => ['version' => '1.4.4'],
    'prosemirror-transform' => ['version' => '1.12.7'],
    'prosemirror-view' => ['version' => '1.44.0'],
    'prosemirror-view/style/prosemirror.min.css' => ['version' => '1.44.0', 'type' => 'css'],
    'rope-sequence' => ['version' => '1.3.4'],
    'w3c-keyname' => ['version' => '2.2.8'],
];
