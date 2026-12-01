export type ReleaseID = number;

/** ReleaseTransformer. */
export interface Release {
    id: ReleaseID;
    /** Semver, e.g. `1.4.0`. */
    version: string;
    /** Tiptap HTML. */
    body: string;
    /** `null` while the release is a draft. */
    published_at: string | null;
    created_at: string | null;
    updated_at: string | null;
}

const releaseDateFormatter = new Intl.DateTimeFormat('uk-UA', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

export function formatReleaseDate(value: string | null): string | null {
    return value ? releaseDateFormatter.format(new Date(value)) : null;
}
