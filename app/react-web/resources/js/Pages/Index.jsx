import { ArrowRightIcon } from "@phosphor-icons/react";
import { ArticleList } from "@/components/blog/article-row";
import { MarkerLink } from "@/components/blog/marker-link";
import { SiteLayout } from "@/components/blog/site-layout";

const facts = [
    ["Experience", "7 Years"],
    ["Stack", "JS & PHP"],
    ["Infra", "Docker"],
    ["Learning", "Kubernetes"],
];

export default function IndexPage({ posts = [] }) {
    return (
        <SiteLayout active="Home">
            <section className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white px-4 py-12 md:mx-auto sm:px-6 md:py-20">
                    <div className="flex max-w-3xl flex-col gap-5 sm:gap-6">
                        <h1 className="text-balance text-4xl font-bold tracking-tight sm:text-5xl md:text-6xl">
                            Anggit Ari Utomo
                        </h1>
                        <p className="max-w-prose text-lg leading-relaxed text-muted-foreground">
                            Software engineer with 7 years of experience in JavaScript and PHP. I
                            self-host my own stack with Docker and I&apos;m currently learning
                            Kubernetes.
                        </p>
                        <dl className="grid max-w-2xl grid-cols-2 divide-x divide-y border sm:grid-cols-4 sm:divide-y-0">
                            {facts.map(([label, value]) => (
                                <div key={label} className="flex flex-col gap-1 px-3 py-3 sm:px-4">
                                    <dt className="font-mono text-[10px] uppercase text-muted-foreground sm:text-xs">
                                        {label}
                                    </dt>
                                    <dd className="font-mono text-xs tabular-nums sm:text-sm">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </div>
            </section>
            <section className="w-full border-b">
                <div className="mx-4 max-w-5xl border-x bg-white md:mx-auto">
                    <div className="flex items-center justify-between gap-4 border-b bg-white px-4 py-4 sm:px-6">
                        <h2 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Latest Articles
                        </h2>
                        <MarkerLink
                            href="/blog"
                            className="font-mono text-xs text-primary sm:text-sm"
                            icon={ArrowRightIcon}
                        >
                            All articles
                        </MarkerLink>
                    </div>
                    {posts.length > 0 ? (
                        <ArticleList posts={posts} compact />
                    ) : (
                        <p className="p-6 text-sm text-muted-foreground">
                            New articles are on the way.
                        </p>
                    )}
                </div>
            </section>
        </SiteLayout>
    );
}
