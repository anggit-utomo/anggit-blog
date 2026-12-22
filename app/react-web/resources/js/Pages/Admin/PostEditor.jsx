import { Head, useForm } from "@inertiajs/react";
import { useEffect, useMemo, useRef, useState } from "react";
import { Eye, PencilSimple } from "@phosphor-icons/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { AdminStatusLabel } from "@/components/admin/admin-status-label";
import { BackTextLink } from "@/components/navigation/back-text-link";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";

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
            } else if (/^[-*]\s/.test(line)) {
                result.push({ type: "list", value: line.replace(/^[-*]\s+/, "") });
            } else if (line.trim()) {
                result.push({ type: "paragraph", value: line });
            }
        }

        return result;
    }, [content]);

    return (
        <div className="min-h-80 space-y-4 border bg-muted/20 p-4 sm:p-6">
            {blocks.length ? blocks.map((block, index) => {
                if (block.type === "code") {
                    return <pre key={index} className="overflow-x-auto border bg-background p-4 font-mono text-xs">{block.value}</pre>;
                }
                if (block.type === "list") {
                    return <ul key={index} className="list-disc pl-6"><li>{block.value}</li></ul>;
                }
                if (block.type === "h1") return <h2 key={index} className="text-2xl font-semibold">{block.value}</h2>;
                if (block.type === "h2") return <h2 key={index} className="text-xl font-semibold">{block.value}</h2>;
                if (block.type === "h3") return <h3 key={index} className="text-lg font-semibold">{block.value}</h3>;
                return <p key={index} className="whitespace-pre-wrap text-sm leading-7">{block.value}</p>;
            }) : <p className="text-sm text-muted-foreground">Your Markdown preview will appear here.</p>}
        </div>
    );
}

export default function PostEditor({ post = null, errors = {}, values = {} }) {
    const initial = {
        title: values.title ?? post?.title ?? "",
        slug: values.slug ?? post?.slug ?? "",
        summary: values.summary ?? post?.summary ?? "",
        content: values.content ?? post?.content ?? "",
        category: values.category ?? post?.category ?? "",
        status: values.status ?? post?.status ?? "DRAFT",
    };
    const { data, setData, post: submitPost, put, processing } = useForm(initial);
    const [slugTouched, setSlugTouched] = useState(Boolean(post));
    const [mode, setMode] = useState("markdown");
    const contentRef = useRef(null);

    useEffect(() => {
        if (!slugTouched && !post) setData("slug", slugify(data.title));
    }, [data.title, post, setData, slugTouched]);

    const submit = (event) => {
        event.preventDefault();
        const action = post ? put : submitPost;
        action(post ? `/admin/posts/${post.id}` : "/admin/posts");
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
                                    <AdminStatusLabel status={data.status} />
                                </div>
                                <label className="flex flex-col gap-2 text-sm font-medium">
                                    Title
                                    <Input value={data.title} onChange={(event) => setData("title", event.target.value)} className="rounded-none" />
                                    {errors.title && <span className="text-xs text-destructive">{errors.title}</span>}
                                </label>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className="flex flex-col gap-2 text-sm font-medium">
                                        Slug
                                        <Input value={data.slug} onChange={(event) => { setSlugTouched(true); setData("slug", slugify(event.target.value)); }} className="rounded-none font-mono text-xs" />
                                        {errors.slug && <span className="text-xs text-destructive">{errors.slug}</span>}
                                    </label>
                                    <label className="flex flex-col gap-2 text-sm font-medium">
                                        Summary
                                        <Input value={data.summary} onChange={(event) => setData("summary", event.target.value)} className="rounded-none" />
                                        {errors.summary && <span className="text-xs text-destructive">{errors.summary}</span>}
                                    </label>
                                </div>
                            </div>
                            <section aria-label="Markdown editor" className="min-w-0">
                                <div className="flex flex-wrap items-center justify-between gap-3 border-b bg-muted/30 p-3">
                                    <div role="toolbar" aria-label="Markdown formatting" className="flex flex-wrap gap-2">
                                        {toolbarItems.map(([label, snippet]) => (
                                            <Button key={label} type="button" variant="outline" size="sm" onClick={() => insertMarkdown(snippet)} className="rounded-none font-mono text-xs">
                                                {label}
                                            </Button>
                                        ))}
                                    </div>
                                    <div className="flex gap-1" role="group" aria-label="Editor view">
                                        <Button type="button" size="sm" variant={mode === "markdown" ? "default" : "outline"} onClick={() => setMode("markdown")} className="rounded-none font-mono text-xs">
                                            <PencilSimple aria-hidden="true" /> Markdown
                                        </Button>
                                        <Button type="button" size="sm" variant={mode === "preview" ? "default" : "outline"} onClick={() => setMode("preview")} className="rounded-none font-mono text-xs">
                                            <Eye aria-hidden="true" /> Preview
                                        </Button>
                                    </div>
                                </div>
                                <div className="p-4 sm:p-6">
                                    {mode === "markdown" ? (
                                        <Textarea
                                            ref={contentRef}
                                            aria-label="Markdown content"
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
                                        onChange={(event) => setData("status", event.target.value)}
                                        className="h-9 border border-input bg-background px-3 font-mono text-xs"
                                    >
                                        <option value="DRAFT">Draft</option>
                                        <option value="PUBLISHED">Published</option>
                                    </select>
                                    {errors.status && <span className="text-xs text-destructive">{errors.status}</span>}
                                </label>
                                {errors.post && <p className="text-xs text-destructive">{errors.post}</p>}
                                <div className="flex flex-col gap-2">
                                    <Button type="submit" disabled={processing} className="w-full rounded-none font-mono text-xs">
                                        {processing ? "Saving…" : data.status === "PUBLISHED" ? "Save & Publish" : "Save Draft"}
                                    </Button>
                                    {post?.status === "PUBLISHED" && data.status === "PUBLISHED" && (
                                        <p className="text-xs text-muted-foreground">Saving published changes updates the live post.</p>
                                    )}
                                </div>
                            </section>
                            <section className="space-y-4 p-4 sm:p-6">
                                <h2 className="font-semibold">Categories</h2>
                                <label className="flex flex-col gap-2 text-sm font-medium">
                                    Category
                                    <Input value={data.category} onChange={(event) => setData("category", event.target.value)} className="rounded-none" />
                                </label>
                                <p className="text-xs text-muted-foreground">Multiple category assignment will be available with category management.</p>
                            </section>
                            <section className="space-y-2 p-4 sm:p-6">
                                <h2 className="font-semibold">Article audio</h2>
                                <p className="font-mono text-[10px] text-muted-foreground">COMING IN A FUTURE PHASE</p>
                            </section>
                        </aside>
                    </div>
                </form>
            </AdminLayout>
        </>
    );
}
