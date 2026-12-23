import { Head, router, useForm } from "@inertiajs/react";
import { useEffect, useMemo, useRef, useState } from "react";
import { Eye, PencilSimple } from "@phosphor-icons/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { AdminStatusLabel } from "@/components/admin/admin-status-label";
import { BackTextLink } from "@/components/navigation/back-text-link";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "@/components/ui/toast";

const toolbarItems = [
    ["H2", "## Heading"],
    ["H3", "### Subheading"],
    ["Link", "[link text](https://example.com)"],
    ["List", "- List item"],
    ["Code", "```\ncode\n```"],
];

function slugify(value) {
    return value.toLowerCase().trim().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
}

function renderInlineMarkdown(text) {
    const nodes = [];
    const pattern = /\[([^\]]+)\]\(([^)\s]+)\)|\*\*(.+?)\*\*|\*([^*]+)\*|`([^`]+)`/g;
    let cursor = 0;
    let match;

    while ((match = pattern.exec(text)) !== null) {
        if (match.index > cursor) nodes.push(text.slice(cursor, match.index));
        if (match[1] !== undefined) {
            const href = match[2];
            const isSafe = /^(https?:|mailto:|\/|#)/i.test(href);
            nodes.push(isSafe
                ? <a key={match.index} href={href} className="text-primary underline">{match[1]}</a>
                : match[1]);
        } else if (match[3] !== undefined) {
            nodes.push(<strong key={match.index}>{match[3]}</strong>);
        } else if (match[4] !== undefined) {
            nodes.push(<em key={match.index}>{match[4]}</em>);
        } else {
            nodes.push(<code key={match.index} className="border bg-muted px-1 font-mono text-xs">{match[5]}</code>);
        }
        cursor = pattern.lastIndex;
    }

    if (cursor < text.length) nodes.push(text.slice(cursor));

    return nodes;
}

function MarkdownPreview({ content }) {
    const blocks = useMemo(() => {
        const result = [];
        let codeLines = [];
        let inCode = false;

        for (const line of content.split("\n")) {
            if (line.startsWith("```")) {
                if (inCode) {
                    result.push({ type: "code", value: codeLines.join("\n") });
                    codeLines = [];
                }
                inCode = !inCode;
            } else if (inCode) {
                codeLines.push(line);
            } else if (/^#{1,3}\s/.test(line)) {
                const depth = line.match(/^#+/)[0].length;
                result.push({ type: `h${depth}`, value: line.replace(/^#{1,3}\s+/, "") });
            } else if (/^\s*(?:[-*]|\d+[.)])\s/.test(line)) {
                const match = line.match(/^(\s*)([-*]|\d+[.)])\s+/);
                result.push({
                    type: /^\d/.test(match[2]) ? "orderedList" : "list",
                    level: Math.floor(match[1].length / 2),
                    value: line.slice(match[0].length),
                });
            } else if (line.trim()) {
                result.push({ type: "paragraph", value: line });
            }
        }
        if (inCode) result.push({ type: "code", value: codeLines.join("\n") });

        return result;
    }, [content]);

    return (
        <div className="min-h-80 space-y-4 border bg-muted/20 p-4 sm:p-6">
            {blocks.length ? blocks.map((block, index) => {
                if (block.type === "code") {
                    return <pre key={index} className="overflow-x-auto border bg-background p-4 font-mono text-xs">{block.value}</pre>;
                }
                if (block.type === "list") {
                    return (
                        <ul key={index} className="list-disc pl-6" style={{ marginLeft: `${block.level * 1.25}rem` }}>
                            <li>{renderInlineMarkdown(block.value)}</li>
                        </ul>
                    );
                }
                if (block.type === "orderedList") {
                    return (
                        <ol key={index} className="list-decimal pl-6" style={{ marginLeft: `${block.level * 1.25}rem` }}>
                            <li>{renderInlineMarkdown(block.value)}</li>
                        </ol>
                    );
                }
                if (block.type === "h1") return <h2 key={index} className="text-2xl font-semibold">{renderInlineMarkdown(block.value)}</h2>;
                if (block.type === "h2") return <h2 key={index} className="text-xl font-semibold">{renderInlineMarkdown(block.value)}</h2>;
                if (block.type === "h3") return <h3 key={index} className="text-lg font-semibold">{renderInlineMarkdown(block.value)}</h3>;
                return <p key={index} className="whitespace-pre-wrap text-sm leading-7">{renderInlineMarkdown(block.value)}</p>;
            }) : <p className="text-sm text-muted-foreground">Your Markdown preview will appear here.</p>}
        </div>
    );
}

function toLocalDateTimeInput(value) {
    if (!value) return "";
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60_000);
    return local.toISOString().slice(0, 16);
}

export default function PostEditor({ post = null, errors = {}, values = {}, categories = [] }) {
    const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone || "UTC";
    const initial = {
        title: values.title ?? post?.title ?? "",
        slug: values.slug ?? post?.slug ?? "",
        summary: values.summary ?? post?.summary ?? "",
        content: values.content ?? post?.content ?? "",
        category: values.category ?? post?.category ?? "",
        categories: values.categories ?? post?.categories ?? (post?.category ? [post.category] : []),
        status: values.status ?? post?.status ?? "DRAFT",
        scheduleAt: toLocalDateTimeInput(values.scheduleAt ?? post?.scheduleAt ?? ""),
        scheduleTimezone: values.scheduleTimezone ?? browserTimezone,
    };
    const { data, setData, post: submitPost, processing } = useForm(initial);
    const [postId, setPostId] = useState(post?.id ?? null);
    const [slugTouched, setSlugTouched] = useState(Boolean(post));
    const [mode, setMode] = useState("markdown");
    const [confirmPublishOpen, setConfirmPublishOpen] = useState(false);
    const [audioConfirmOpen, setAudioConfirmOpen] = useState(false);
    const [audioProcessing, setAudioProcessing] = useState(false);
    const [autosaveState, setAutosaveState] = useState("saved");
    const contentRef = useRef(null);
    const lastSavedData = useRef(JSON.stringify(initial));
    const isSaving = processing || autosaveState === "saving";

    useEffect(() => {
        if (!slugTouched && !post) setData("slug", slugify(data.title));
    }, [data.title, post, setData, slugTouched]);

    useEffect(() => {
        const serialized = JSON.stringify(data);
        if (processing || serialized === lastSavedData.current) return undefined;

        setAutosaveState("unsaved");
        if (!data.title.trim() || !data.slug.trim() || !data.content.trim()) {
            return undefined;
        }

        const timeout = window.setTimeout(async () => {
            setAutosaveState("saving");

            try {
                const response = await fetch("/admin/posts/autosave", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                    },
                    body: JSON.stringify({ ...data, id: postId }),
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error("Autosave failed");
                }

                if (result.postId) {
                    setPostId(result.postId);
                    if (!postId && !post?.id) {
                        window.history.replaceState(
                            window.history.state,
                            "",
                            `/admin/posts/${result.postId}/edit`,
                        );
                    }
                }
                lastSavedData.current = serialized;
                setAutosaveState("saved");
            } catch {
                setAutosaveState("error");
            }
        }, 10_000);

        return () => window.clearTimeout(timeout);
    }, [data, postId, processing]);

    const save = () => {
        if (isSaving) return;
        submitPost(postId !== null ? `/admin/posts/${postId}` : "/admin/posts", {
            onSuccess: () => {
                lastSavedData.current = JSON.stringify(data);
                setAutosaveState("saved");
                toast.add({
                    type: "success",
                    title: data.status === "PUBLISHED" ? "Post published"
                        : data.status === "SCHEDULED" ? "Post scheduled" : "Post saved",
                });
            },
            onError: () => toast.add({ type: "error", title: "Could not save post" }),
        });
    };
    const submit = (event) => {
        event.preventDefault();
        if (isSaving) return;
        if (data.status === "PUBLISHED" || data.status === "SCHEDULED") {
            setConfirmPublishOpen(true);
            return;
        }
        save();
    };

    const insertMarkdown = (snippet) => {
        const input = contentRef.current;
        const start = input?.selectionStart ?? data.content.length;
        const end = input?.selectionEnd ?? start;
        const content = `${data.content.slice(0, start)}${snippet}${data.content.slice(end)}`;
        setData("content", content);
        requestAnimationFrame(() => {
            input?.focus();
            input?.setSelectionRange(start + snippet.length, start + snippet.length);
        });
    };

    return (
        <>
            <Head title={`${post ? "Edit Post" : "Create Post"} · Admin`} />
            <AdminLayout activeItem="posts" breadcrumb={post ? "Edit Post" : "Create Post"}>
                <AdminPageHeader
                    title={post ? "Edit Post" : "Create Post"}
                    description="Write in Markdown, review the preview, then save your post."
                    actions={
                        <BackTextLink href="/admin/posts">Back to Posts</BackTextLink>
                    }
                />
                <form onSubmit={submit}>
                    <div className="grid lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <section className="min-w-0 divide-y border-b lg:border-r">
                            <div className="space-y-4 p-4 sm:p-6">
                                <div className="flex items-center justify-between">
                                    <h2 className="font-mono text-xs uppercase tracking-wide text-muted-foreground">Post details</h2>
                                    <div className="flex items-center gap-3">
                                        <span role="status" aria-live="polite" className="font-mono text-[10px] text-muted-foreground">
                                            {autosaveState === "saving" && "SAVING…"}
                                            {autosaveState === "saved" && "SAVED"}
                                            {autosaveState === "unsaved" && "UNSAVED CHANGES"}
                                            {autosaveState === "error" && "AUTOSAVE FAILED"}
                                        </span>
                                        <AdminStatusLabel status={data.status} />
                                    </div>
                                </div>
                                <label className="flex flex-col gap-2 text-sm font-medium">
                                    Title
                                            <Input disabled={isSaving} value={data.title} onChange={(event) => setData("title", event.target.value)} className="rounded-none" />
                                    {errors.title && <span className="text-xs text-destructive">{errors.title}</span>}
                                </label>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className="flex flex-col gap-2 text-sm font-medium">
                                        Slug
                                                <Input disabled={isSaving} value={data.slug} onChange={(event) => { setSlugTouched(true); setData("slug", slugify(event.target.value)); }} className="rounded-none font-mono text-xs" />
                                        {errors.slug && <span className="text-xs text-destructive">{errors.slug}</span>}
                                    </label>
                                    <label className="flex flex-col gap-2 text-sm font-medium">
                                        Summary
                                                <Input disabled={isSaving} value={data.summary} onChange={(event) => setData("summary", event.target.value)} className="rounded-none" />
                                        {errors.summary && <span className="text-xs text-destructive">{errors.summary}</span>}
                                    </label>
                                </div>
                            </div>
                            <section aria-label="Markdown editor" className="min-w-0">
                                <div className="flex flex-wrap items-center justify-between gap-3 border-b bg-muted/30 p-3">
                                    <div role="toolbar" aria-label="Markdown formatting" className="flex flex-wrap gap-2">
                                        {toolbarItems.map(([label, snippet]) => (
                                            <Button key={label} type="button" variant="outline" size="sm" disabled={isSaving} onClick={() => insertMarkdown(snippet)} className="rounded-none font-mono text-xs">
                                                {label}
                                            </Button>
                                        ))}
                                    </div>
                                    <div className="flex gap-1" role="group" aria-label="Editor view">
                                        <Button type="button" size="sm" variant={mode === "markdown" ? "default" : "outline"} disabled={isSaving} onClick={() => setMode("markdown")} className="rounded-none font-mono text-xs">
                                            <PencilSimple aria-hidden="true" /> Markdown
                                        </Button>
                                        <Button type="button" size="sm" variant={mode === "preview" ? "default" : "outline"} disabled={isSaving} onClick={() => setMode("preview")} className="rounded-none font-mono text-xs">
                                            <Eye aria-hidden="true" /> Preview
                                        </Button>
                                    </div>
                                </div>
                                <div className="p-4 sm:p-6">
                                    {mode === "markdown" ? (
                                        <Textarea
                                            ref={contentRef}
                                            aria-label="Markdown content"
                                            disabled={isSaving}
                                            value={data.content}
                                            onChange={(event) => setData("content", event.target.value)}
                                            className="min-h-96 resize-y rounded-none font-mono text-xs leading-6"
                                        />
                                    ) : <MarkdownPreview content={data.content} />}
                                    {errors.content && <p className="mt-2 text-xs text-destructive">{errors.content}</p>}
                                </div>
                            </section>
                        </section>
                        <aside className="divide-y border-b lg:sticky lg:top-0 lg:self-start">
                            <section className="space-y-4 p-4 sm:p-6">
                                <h2 className="font-semibold">Publishing</h2>
                                <label className="flex flex-col gap-2 text-sm font-medium">
                                    Post state
                                    <select
                                        value={data.status}
                                        disabled={isSaving}
                                        onChange={(event) => setData("status", event.target.value)}
                                        className="h-9 border border-input bg-background px-3 font-mono text-xs"
                                    >
                                        <option value="DRAFT">Draft</option>
                                        <option value="PUBLISHED">Published</option>
                                        <option value="SCHEDULED">Scheduled</option>
                                    </select>
                                    {errors.status && <span className="text-xs text-destructive">{errors.status}</span>}
                                </label>
                                {data.status === "SCHEDULED" && (
                                    <label className="flex flex-col gap-2 text-sm font-medium">
                                        Publish at ({data.scheduleTimezone})
                                        <Input
                                            type="datetime-local"
                                            disabled={isSaving}
                                            value={data.scheduleAt}
                                            onChange={(event) => setData("scheduleAt", event.target.value)}
                                            className="rounded-none font-mono text-xs"
                                        />
                                        {errors.scheduleAt && <span className="text-xs text-destructive">{errors.scheduleAt}</span>}
                                    </label>
                                )}
                                {errors.post && <p className="text-xs text-destructive">{errors.post}</p>}
                                <div className="flex flex-col gap-2">
                                <Button type="submit" disabled={isSaving} className="w-full rounded-none font-mono text-xs">
                                    {isSaving ? "Saving…" : data.status === "PUBLISHED" ? "Save & Publish" : data.status === "SCHEDULED" ? "Schedule Post" : "Save Draft"}
                                    </Button>
                                    {post?.isPublished && (
                                        <p className="text-xs text-muted-foreground">Autosaved edits stay private until you explicitly publish.</p>
                                    )}
                                </div>
                            </section>
                            <section className="space-y-4 p-4 sm:p-6">
                                <h2 className="font-semibold">Categories</h2>
                                {categories.length ? (
                                    <div className="flex flex-col gap-2">
                                        {categories.map((category) => (
                                            <label key={category.id} className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={data.categories.includes(category.name)}
                                                    disabled={isSaving}
                                                    onCheckedChange={(checked) => setData(
                                                        "categories",
                                                        checked
                                                            ? [...data.categories, category.name]
                                                            : data.categories.filter((name) => name !== category.name),
                                                    )}
                                                />
                                                {category.name}
                                            </label>
                                        ))}
                                    </div>
                                ) : <p className="text-xs text-muted-foreground">Create an active category to assign it to this post.</p>}
                                {errors.categories && <p className="text-xs text-destructive">{errors.categories}</p>}
                            </section>
                            <section className="space-y-2 p-4 sm:p-6">
                                <div className="flex items-center justify-between gap-3">
                                    <h2 className="font-semibold">Article audio</h2>
                                    <span className="font-mono text-[10px] text-muted-foreground">
                                        {post?.audioStatus ?? "GENERATED ON PUBLISH"}
                                    </span>
                                </div>
                                <p className="text-xs leading-5 text-muted-foreground">
                                    Piper audio is generated asynchronously on publication. Editing published content invalidates the old audio until its replacement is ready.
                                </p>
                                {post?.status === "PUBLISHED" && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={isSaving || audioProcessing || post.audioStatus === "PENDING"}
                                        onClick={() => setAudioConfirmOpen(true)}
                                        className="rounded-none font-mono text-xs"
                                    >
                                        Invalidate &amp; regenerate
                                    </Button>
                                )}
                            </section>
                        </aside>
                    </div>
                </form>
                <ConfirmDialog
                    open={confirmPublishOpen}
                    onOpenChange={setConfirmPublishOpen}
                    title={data.status === "PUBLISHED" ? "Publish this post?" : "Schedule this post?"}
                    description={data.status === "PUBLISHED"
                        ? "This post will be visible on the public site as soon as it is saved."
                        : `This post will become public at ${data.scheduleAt} (${data.scheduleTimezone}).`}
                    confirmLabel={data.status === "PUBLISHED" ? "Publish post" : "Schedule post"}
                    onConfirm={save}
                    disabled={isSaving}
                />
                <ConfirmDialog
                    open={audioConfirmOpen}
                    onOpenChange={setAudioConfirmOpen}
                    title="Regenerate article audio?"
                    description="The current cached audio will be removed immediately. A replacement will be generated in the background and will be unavailable until ready."
                    confirmLabel="Regenerate audio"
                    disabled={audioProcessing}
                    onConfirm={() => {
                        if (!post?.id || audioProcessing) return;
                        router.post(`/admin/posts/${post.id}/audio/regenerate`, {}, {
                            onStart: () => setAudioProcessing(true),
                            onSuccess: () => toast.add({ type: "info", title: "Audio regeneration queued" }),
                            onError: () => toast.add({ type: "error", title: "Could not queue audio regeneration" }),
                            onFinish: () => setAudioProcessing(false),
                        });
                    }}
                />
            </AdminLayout>
        </>
    );
}
