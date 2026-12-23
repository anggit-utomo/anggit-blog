import { ArrowRightIcon } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";

export function ArticleRow({ post, compact = false }) {
    return (
        <article className="flex flex-col gap-4 bg-white p-4 sm:p-6 md:flex-row md:items-center md:justify-between">
            <header className="flex max-w-prose flex-col gap-2">
                <p className="font-mono text-xs uppercase tabular-nums text-muted-foreground">
                    {post.publishedAt} <span aria-hidden="true">·</span> {(post.categories?.length ? post.categories : [post.category]).filter(Boolean).join(" · ")}
                    <span aria-hidden="true"> · </span>
                    {post.readTimeMinutes} min read
                </p>
                <h3
                    className={`font-semibold tracking-tight ${compact ? "text-base" : "text-xl"}`}
                >
                    <MarkerLink
                        href={`/blog/${encodeURIComponent(post.slug)}`}
                        markerStyle="wave"
                        className="font-sans text-foreground"
                    >
                        {post.title}
                    </MarkerLink>
                </h3>
                <p className={`text-pretty text-muted-foreground ${compact ? "text-sm" : ""}`}>
                    {post.summary}
                </p>
            </header>
            <footer className="shrink-0">
                <MarkerLink
                    href={`/blog/${encodeURIComponent(post.slug)}`}
                    className="font-mono text-xs text-primary sm:text-sm"
                    icon={ArrowRightIcon}
                    iconClassName="transition-transform duration-200 group-hover:translate-x-1 group-focus-visible:translate-x-1"
                >
                    Read more
                </MarkerLink>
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
