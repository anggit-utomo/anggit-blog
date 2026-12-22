import { ArrowLeftIcon } from "@phosphor-icons/react";
import { SiteLayout } from "@/components/blog/site-layout";

export default function BlogShowPage({ post }) {
    return (
        <SiteLayout active="Blog">
            <article className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white px-4 py-10 md:mx-auto sm:px-6 md:py-16">
                    <div className="mx-auto flex max-w-3xl flex-col gap-8">
                        <a
                            href="/blog"
                            className="inline-flex w-fit items-center gap-2 font-mono text-xs text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeftIcon aria-hidden="true" />
                            All articles
                        </a>
                        <header className="flex flex-col gap-4 border-b pb-8">
                            <p className="font-mono text-xs uppercase tabular-nums text-muted-foreground">
                                {post.publishedAt} <span aria-hidden="true">·</span> {post.category}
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
                        <div
                            className="flex flex-col gap-5 font-article text-lg leading-[1.7] text-foreground [&_a]:text-primary [&_a]:underline [&_code]:font-mono [&_h2]:mt-5 [&_h2]:font-sans [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h3]:mt-4 [&_h3]:font-sans [&_h3]:text-xl [&_h3]:font-semibold [&_li]:ml-6 [&_ol]:list-decimal [&_p]:text-muted-foreground [&_pre]:overflow-x-auto [&_pre]:border [&_pre]:bg-muted [&_pre]:p-4 [&_ul]:list-disc"
                            dangerouslySetInnerHTML={{ __html: post.contentHtml }}
                        />
                    </div>
                </div>
            </article>
        </SiteLayout>
    );
}
