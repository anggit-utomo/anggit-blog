import { useEffect, useState } from "react";
import { ShareNetworkIcon } from "@phosphor-icons/react";
import { router, useForm } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "@/components/ui/toast";
import { SiteLayout } from "@/components/blog/site-layout";
import { WavyRule } from "@/components/blog/wavy-rule";
import { BackTextLink } from "@/components/navigation/back-text-link";

const wideWaveClassName = "-mx-4 w-[calc(100%+2rem)] text-marker-highlight sm:-mx-6 sm:w-[calc(100%+3rem)]";

export default function BlogShowPage({ post, comments = [], commentResult = "", audioUrl = null, audioStatus = "PENDING" }) {
    const form = useForm({ nickname: "", content: "", website: "" });
    const [confirmOpen, setConfirmOpen] = useState(false);
    useEffect(() => {
        if (audioStatus !== "PENDING") return undefined;
        const interval = window.setInterval(() => {
            router.reload({ only: ["audioStatus", "audioUrl"], preserveScroll: true });
        }, 5000);
        return () => window.clearInterval(interval);
    }, [audioStatus, post.slug]);
    const submitComment = (event) => {
        event.preventDefault();
        if (form.processing) return;
        setConfirmOpen(true);
    };
    const confirmSubmit = () => {
        if (form.processing) return;
        form.post(`/blog/${encodeURIComponent(post.slug)}/comments`, {
            preserveScroll: true,
            onSuccess: (page) => {
                if (page.props.commentResult !== "submitted") {
                    toast.add({
                        type: "error",
                        title: "Comment not submitted",
                        description: "Check the fields and try again.",
                    });
                    return;
                }
                form.reset("nickname", "content", "website");
                toast.add({
                    type: "success",
                    title: "Comment submitted",
                    description: "It will appear after moderator approval.",
                });
            },
            onError: () => toast.add({ type: "error", title: "Could not submit comment" }),
        });
    };
    const shareArticle = async () => {
        const url = window.location.href;
        try {
            if (navigator.share) {
                await navigator.share({ title: post.title, url });
                return;
            }
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(url);
            } else {
                const input = document.createElement("textarea");
                input.value = url;
                input.style.position = "fixed";
                input.style.opacity = "0";
                document.body.append(input);
                input.select();
                const copied = document.execCommand("copy");
                input.remove();
                if (!copied) throw new Error("Clipboard copy failed");
            }
            toast.add({ type: "success", title: "Article link copied" });
        } catch (error) {
            if (error?.name !== "AbortError") {
                toast.add({ type: "error", title: "Could not share article" });
            }
        }
    };

    return (
        <SiteLayout active="Blog">
            <article className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white px-4 py-10 md:mx-auto sm:px-6 md:py-16">
                    <div className="mx-auto max-w-5xl">
                        <div className="mx-auto flex max-w-3xl flex-col gap-8">
                            <BackTextLink href="/blog">Back to All Articles</BackTextLink>
                            <header className="flex flex-col gap-4">
                                <p className="font-mono text-xs uppercase tabular-nums text-muted-foreground">
                                    {post.publishedAt} <span aria-hidden="true">·</span> {(post.categories?.length ? post.categories : [post.category]).filter(Boolean).join(" · ")}
                                    <span aria-hidden="true"> · </span>
                                    {post.readTimeMinutes} min read
                                </p>
                                <h1 className="text-balance text-3xl font-medium tracking-tight sm:text-4xl md:text-5xl">
                                    {post.title}
                                </h1>
                                <p className="text-lg leading-relaxed text-muted-foreground">
                                    {post.summary}
                                </p>
                            </header>
                            <div className="flex min-w-0 items-end gap-3">
                                <div className="flex min-w-0 flex-1 flex-col gap-2">
                                    <p className="font-mono text-[10px] uppercase tracking-wide text-muted-foreground">
                                        Listen to article · cached TTS
                                    </p>
                                    {audioUrl ? (
                                        <audio controls preload="none" className="h-10 w-full" src={audioUrl}>
                                            Your browser does not support audio playback.
                                        </audio>
                                    ) : (
                                        <p role="status" className="truncate text-xs text-muted-foreground">
                                            {audioStatus === "FAILED" ? "Article audio is temporarily unavailable." :
                                                audioStatus === "NOT_AVAILABLE" ? "Article audio is not available." : "Preparing cached audio…"}
                                        </p>
                                    )}
                                </div>
                                <Button type="button" variant="outline" onClick={shareArticle} className="h-9 shrink-0 rounded-none px-3 font-mono text-xs">
                                    <ShareNetworkIcon data-icon="inline-start" aria-hidden="true" />
                                    Share
                                </Button>
                            </div>
                        </div>
                        <WavyRule className={`${wideWaveClassName} my-8 h-2`} />
                        <div
                            className="mx-auto flex max-w-3xl flex-col gap-5 font-article text-lg leading-[1.7] text-foreground [&_a]:text-primary [&_a]:underline [&_code]:font-mono [&_h2]:mt-5 [&_h2]:font-sans [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h3]:mt-4 [&_h3]:font-sans [&_h3]:text-xl [&_h3]:font-semibold [&_li]:ml-6 [&_ol]:list-decimal [&_p]:text-muted-foreground [&_pre]:overflow-x-auto [&_pre]:border [&_pre]:bg-muted [&_pre]:p-4 [&_pre]:font-mono [&_pre]:text-sm [&_pre]:leading-relaxed [&_pre_code]:text-sm [&_pre_code]:leading-relaxed [&_ul]:list-disc"
                            dangerouslySetInnerHTML={{ __html: post.contentHtml }}
                        />
                    </div>
                    <section id="comments" className="mx-auto mt-20 max-w-5xl md:mt-24">
                        <WavyRule className={`${wideWaveClassName} mb-6 h-2`} />
                        <div className="mx-auto max-w-3xl mt-20 md:mt-24">
                            <h2 className="text-2xl font-semibold">Comments</h2>
                            <div className="mt-6 space-y-5">
                                {comments.length ? comments.map((comment) => (
                                    <article key={comment.id} className="border-b pb-5">
                                        <p className="font-mono text-xs text-muted-foreground">{comment.nickname} · {comment.createdAt}</p>
                                        <p className="mt-2 whitespace-pre-wrap text-sm leading-6">{comment.content}</p>
                                    </article>
                                )) : <p className="mt-4 text-sm text-muted-foreground">No approved comments yet.</p>}
                            </div>
                            <form onSubmit={submitComment} className="mt-8 grid gap-4">
                                <h3 className="font-semibold">Leave a comment</h3>
                                {commentResult === "submitted" && (
                                    <p role="status" className="text-sm">
                                        Your comment was saved and will appear after it is approved by a moderator.
                                    </p>
                                )}
                                {commentResult === "invalid" && (
                                    <p role="alert" className="text-sm text-destructive">Please check your nickname and comment, then try again.</p>
                                )}
                                <label className="grid gap-2 text-sm font-medium">
                                    Nickname
                                    <Input required minLength={2} maxLength={50} disabled={form.processing} value={form.data.nickname} onChange={(event) => form.setData("nickname", event.target.value)} className="rounded-none" />
                                </label>
                                <label className="grid gap-2 text-sm font-medium">
                                    Comment
                                    <Textarea required minLength={2} maxLength={2000} disabled={form.processing} value={form.data.content} onChange={(event) => form.setData("content", event.target.value)} className="min-h-32 rounded-none" />
                                </label>
                                <label aria-hidden="true" className="absolute left-[-10000px] h-px w-px overflow-hidden">
                                    Website
                                    <input tabIndex={-1} autoComplete="off" disabled={form.processing} value={form.data.website} onChange={(event) => form.setData("website", event.target.value)} />
                                </label>
                                <p className="text-xs text-muted-foreground">Comments are reviewed before they appear. No account or email is required.</p>
                                <Button type="submit" disabled={form.processing} className="w-fit rounded-none font-mono text-xs">
                                    {form.processing ? "Submitting…" : "Submit comment"}
                                </Button>
                            </form>
                        </div>
                        <ConfirmDialog
                            open={confirmOpen}
                            onOpenChange={setConfirmOpen}
                            title="Submit this comment?"
                            description="Your comment will be sent for moderation and will appear publicly only after approval."
                            confirmLabel="Submit comment"
                            onConfirm={confirmSubmit}
                            disabled={form.processing}
                        />
                    </section>
                </div>
            </article>
        </SiteLayout>
    );
}
