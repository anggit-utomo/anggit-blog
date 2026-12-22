import { ArrowRightIcon } from "@phosphor-icons/react";

export function ArticleRow({ post, compact = false }) {
    return (
        <article className="flex flex-col gap-4 bg-background p-4 transition-colors hover:bg-muted/50 sm:p-6 md:flex-row md:items-center md:justify-between">
            <header className="flex max-w-prose flex-col gap-2">
                <p className="font-mono text-xs uppercase tabular-nums text-muted-foreground">
                    {post.publishedAt} <span aria-hidden="true">·</span> {post.category}
                    <span aria-hidden="true"> · </span>
                    {post.readTimeMinutes} min read
                </p>
                <h3 className={`font-semibold tracking-tight ${compact ? "text-base" : "text-xl"}`}>
                    {post.title}
                </h3>
                <p className={`text-pretty text-muted-foreground ${compact ? "text-sm" : ""}`}>
                    {post.summary}
                </p>
            </header>
            <footer className="shrink-0">
                <a
                    href={`/blog/${encodeURIComponent(post.slug)}`}
                    className="inline-flex items-center gap-2 border-b border-primary pb-1 font-mono text-xs text-primary transition-opacity hover:opacity-70 sm:text-sm"
                >
                    Read more
                    <ArrowRightIcon aria-hidden="true" />
                </a>
            </footer>
        </article>
    );
}

export function ArticleList({ posts, compact = false }) {
    return (
        <div className="divide-y">
            {posts.map((post) => (
                <ArticleRow key={post.id ?? post.slug} post={post} compact={compact} />
            ))}
        </div>
    );
}
