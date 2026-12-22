import { ArrowLeftIcon } from "@phosphor-icons/react";
import { MarkerLink } from "@/components/blog/marker-link";
import { SiteLayout } from "@/components/blog/site-layout";
import { WavyRule } from "@/components/blog/wavy-rule";

export default function BlogShowPage({ post }) {
    return (
        <SiteLayout active="Blog">
            <article className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white px-4 py-10 md:mx-auto sm:px-6 md:py-16">
                    <div className="mx-auto flex max-w-3xl flex-col gap-8">
                        <MarkerLink
                            href="/blog"
                            className="w-fit font-mono text-xs text-muted-foreground"
                            icon={ArrowLeftIcon}
                            iconClassName="transition-transform duration-200 group-hover:translate-x-1 group-focus-visible:translate-x-1"
                            iconPosition="start"
                        >
                            All articles
                        </MarkerLink>
                        <header className="flex flex-col gap-4">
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
                        <WavyRule className="h-2 w-full text-marker-highlight" />
                        <div
                            className="flex flex-col gap-5 font-article text-lg leading-[1.7] text-foreground [&_a]:text-primary [&_a]:underline [&_code]:font-mono [&_h2]:mt-5 [&_h2]:font-sans [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h3]:mt-4 [&_h3]:font-sans [&_h3]:text-xl [&_h3]:font-semibold [&_li]:ml-6 [&_ol]:list-decimal [&_p]:text-muted-foreground [&_pre]:overflow-x-auto [&_pre]:border [&_pre]:bg-muted [&_pre]:p-4 [&_pre]:font-mono [&_pre]:text-sm [&_pre]:leading-relaxed [&_pre_code]:text-sm [&_pre_code]:leading-relaxed [&_ul]:list-disc"
                            dangerouslySetInnerHTML={{ __html: post.contentHtml }}
                        />
                    </div>
                </div>
            </article>
        </SiteLayout>
    );
}
