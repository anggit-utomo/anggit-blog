import { Head, Link } from "@inertiajs/react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { Button } from "@/components/ui/button";

export default function Analytics({ analytics = {} }) {
    const { range = "30", total = 0, previousTotal = 0, topPosts = [], daily = [] } = analytics;
    return (
        <>
            <Head title="Analytics — Admin" />
            <AdminLayout activeItem="analytics" breadcrumb="Analytics">
                <AdminPageHeader title="Analytics" description="Aggregate first-party article views. No cookies, IP addresses, or unique-visitor tracking." />
                <section className="border-b p-4 sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div><p className="font-mono text-xs text-muted-foreground">ARTICLE VIEWS · LAST {range} DAYS</p><p className="mt-2 text-4xl tabular-nums">{total.toLocaleString()}</p><p className="mt-1 text-sm text-muted-foreground">Previous period: {previousTotal.toLocaleString()}</p></div>
                        <div className="flex gap-2">{[7, 30, 90].map((days) => <Button key={days} variant={Number(range) === days ? "default" : "outline"} render={<Link href={`/admin/analytics?days=${days}`} />}>{days} days</Button>)}</div>
                    </div>
                </section>
                <section className="grid gap-6 p-4 sm:p-6 lg:grid-cols-2">
                    <div className="border">
                        <h2 className="border-b px-5 py-4 font-semibold">Top articles</h2>
                        {topPosts.length ? <ol className="divide-y">{topPosts.map((post, index) => <li key={post.slug} className="flex items-center justify-between gap-4 px-5 py-4"><span className="min-w-0"><span className="mr-3 font-mono text-xs text-muted-foreground">{String(index + 1).padStart(2, "0")}</span><a className="hover:underline" href={`/blog/${encodeURIComponent(post.slug)}`}>{post.title}</a></span><span className="font-mono tabular-nums">{post.views}</span></li>)}</ol> : <p className="p-5 text-sm text-muted-foreground">No article views recorded yet.</p>}
                    </div>
                    <div className="border">
                        <h2 className="border-b px-5 py-4 font-semibold">Daily views</h2>
                        {daily.length ? <ol className="max-h-[28rem] divide-y overflow-y-auto">{daily.map((day) => <li key={day.date} className="flex justify-between px-5 py-3 text-sm"><time className="text-muted-foreground">{day.date}</time><span className="font-mono tabular-nums">{day.views}</span></li>)}</ol> : <p className="p-5 text-sm text-muted-foreground">No views recorded in this period.</p>}
                    </div>
                </section>
            </AdminLayout>
        </>
    );
}
