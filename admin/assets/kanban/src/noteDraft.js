/**
 * Reply drafts kept as notes.
 *
 * An AI assistant (Pro reply-draft ability) saves its draft as a note; the
 * notes API hands it to the board as `email_draft = { subject, body }`. The
 * note's only action was "Reply", which answers the note, so turning the draft
 * into an email meant copying it by hand. "Use as email" reads it from here.
 */

/** The draft a note carries ({ subject, body }), or null. */
export function replyDraftOf( note ) {
    const meta = ( note && note.meta ) || {};
    if ( meta.deleted_at ) return null;
    const draft = note && note.email_draft;
    if ( ! draft || typeof draft !== "object" ) return null;
    const body = String( draft.body || "" ).trim();
    if ( ! body ) return null;
    return { subject: String( draft.subject || "" ).trim(), body };
}

/**
 * What the email composer starts with for a draft: its subject (or the usual
 * reply subject when it has none) and its body, followed by the quoted
 * message like any reply.
 */
export function composeFromDraft( draft, fallbackSubject, quotedOriginal ) {
    return {
        subject: draft.subject || fallbackSubject || "",
        body: draft.body + ( quotedOriginal || "" ),
    };
}
