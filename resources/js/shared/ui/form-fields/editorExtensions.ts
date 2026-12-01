import type { Extensions } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import Placeholder from '@tiptap/extension-placeholder'
import TextAlign from '@tiptap/extension-text-align'

export type HeadingLevel = 1 | 2 | 3 | 4 | 5 | 6

export interface EditorExtensionsOptions {
  headingLevels?: HeadingLevel[]
  placeholder?: () => string
}

export const DEFAULT_HEADING_LEVELS: HeadingLevel[] = [1, 2, 3, 4]

/**
 * The one schema for rich text: the editor writes with it and read-only views parse with it,
 * so markup outside it (scripts, event handlers, unknown tags) is dropped on render.
 */
export function createEditorExtensions(options: EditorExtensionsOptions = {}): Extensions {
  return [
    StarterKit.configure({
      heading: { levels: options.headingLevels ?? DEFAULT_HEADING_LEVELS },
      codeBlock: false,
      link: {
        openOnClick: false,
        autolink: true,
        defaultProtocol: 'https',
        HTMLAttributes: {
          class: 'text-primary underline cursor-pointer',
          rel: 'noopener noreferrer nofollow',
          target: '_blank'
        }
      }
    }),
    Placeholder.configure({
      placeholder: options.placeholder ?? ''
    }),
    TextAlign.configure({
      types: ['heading', 'paragraph']
    })
  ]
}
