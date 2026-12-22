import { ArrowRightIcon } from "@phosphor-icons/react";
import { ArticleList } from "@/components/blog/article-row";
import { MarkerLink } from "@/components/blog/marker-link";
import { MarkerText } from "@/components/blog/marker-text";
import { SiteLayout } from "@/components/blog/site-layout";

const facts = [
    { label: "Experience", value: "7 Years" },
    {
        label: "Stack",
        value: (
            <>
                <MarkerText color="#F7DF1E">JavaScript</MarkerText>
                {" & "}
                <MarkerText color="#777BB4">PHP</MarkerText>
            </>
        ),
    },
    { label: "Infra", value: <MarkerText color="#2496ED">Docker</MarkerText> },
    {
        label: "Learning",
        value: (
            <MarkerText color="#16A34A" style="wave">
                Kubernetes
            </MarkerText>
        ),
    },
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
                        <p className="max-w-prose text-lg leading-relaxed text-foreground">
                            Software engineer with 7 years of experience in{" "}
                            <MarkerText color="#F7DF1E" active>
                                JavaScript
                            </MarkerText>{" "}
                            and{" "}
                            <MarkerText color="#777BB4" active>
                                PHP
                            </MarkerText>
                            . I self-host my own stack with{" "}
                            <MarkerText color="#2496ED" active>
                                Docker
                            </MarkerText>{" "}
                            and I&apos;m currently learning{" "}
                            <MarkerText color="#16A34A" style="wave" pulse>
                                Kubernetes
                            </MarkerText>
                            .
                        </p>
                        <dl className="grid max-w-2xl grid-cols-2 divide-x divide-y border sm:grid-cols-4 sm:divide-y-0">
                            {facts.map(({ label, value }) => (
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
                    <div className="flex items-center justify-between gap-4 bg-white px-4 py-4 sm:px-6">
                        <h2 className="text-xl font-semibold tracking-tight underline decoration-2 decoration-wavy decoration-marker-highlight underline-offset-4 sm:text-2xl">
                            Latest Articles
                        </h2>
                        <MarkerLink
                            href="/blog"
                            className="font-mono text-xs text-primary sm:text-sm"
                            icon={ArrowRightIcon}
                            iconClassName="transition-transform duration-200 group-hover:translate-x-1 group-focus-visible:translate-x-1"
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
