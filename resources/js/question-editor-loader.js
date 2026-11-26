import { installKatexEmbedRenderer } from './katex-embeds';

/**
 * What the Admin/Teacher/Staff/School panels load on every page: the math
 * renderer, and a stand-in for the CKEditor that downloads the real editor
 * (~1.5MB, ckeditor-question-editor.js) only when a page first shows a
 * question editor. Vite splits the editor into its own chunk and adds its
 * CSS on that import, so a dashboard or an exam list never pays for it.
 */
window.createQuestionCkEditor = async function createQuestionCkEditor(element, options = {}) {
    const editor = await import('./ckeditor-question-editor.js');

    return editor.createQuestionCkEditor(element, options);
};

// Keeps the math in read-only question content (the live preview panel, the
// question "View" modal, the question picker) rendered — the same shared
// renderer the read-only bundle uses, so both behave identically.
installKatexEmbedRenderer();
