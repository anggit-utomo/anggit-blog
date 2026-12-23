import { Head, router, useForm } from "@inertiajs/react";
import { useState } from "react";
import { AdminLayout, AdminPageHeader } from "@/components/admin/admin-layout";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";

export default function Subscribers({ items = [], total = 0, active = 0, pending = 0, unsubscribed = 0, search = "" }) {
    const form = useForm({ search });
    const [selected, setSelected] = useState(null);
    const [busy, setBusy] = useState(false);
    const remove = () => {
        if (!selected || busy) return;
        router.post(`/admin/subscribers/${selected.id}/remove`, {}, {
            onStart: () => setBusy(true),
            onFinish: () => { setBusy(false); setSelected(null); },
        });
    };
    return (
        <>
            <Head title="Subscribers — Admin" />
            <AdminLayout activeItem="subscribers" breadcrumb="Subscribers">
                <AdminPageHeader title="Subscribers" description="Consent-based newsletter subscriptions. Confirmation is required before activation." />
                <section className="grid grid-cols-2 divide-x divide-y border-b sm:grid-cols-4 sm:divide-y-0">
                    {[["ALL", total], ["ACTIVE", active], ["PENDING", pending], ["UNSUBSCRIBED", unsubscribed]].map(([label, count]) => (
                        <div key={label} className="p-5"><p className="font-mono text-xs text-muted-foreground">{label}</p><p className="mt-2 text-2xl tabular-nums">{count}</p></div>
                    ))}
                </section>
                <section className="p-4 sm:p-6">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <form onSubmit={(event) => { event.preventDefault(); form.get("/admin/subscribers"); }} className="flex gap-2">
                            <Input aria-label="Search subscribers" placeholder="Search email…" value={form.data.search} onChange={(event) => form.setData("search", event.target.value)} />
                            <Button type="submit" variant="outline">Search</Button>
                        </form>
                        <Button render={<a href="/admin/subscribers/export" />} variant="outline">Export CSV</Button>
                    </div>
                    <div className="border">
                        <Table>
                            <TableHeader><TableRow><TableHead>Email</TableHead><TableHead>Status</TableHead><TableHead>Subscribed</TableHead><TableHead>Confirmed</TableHead><TableHead className="text-right">Action</TableHead></TableRow></TableHeader>
                            <TableBody>
                                {items.map((item) => <TableRow key={item.id}>
                                    <TableCell className="font-medium">{item.email}</TableCell>
                                    <TableCell className="font-mono text-xs">{item.status}</TableCell>
                                    <TableCell>{item.createdAt}</TableCell>
                                    <TableCell>{item.confirmedAt ?? "—"}</TableCell>
                                    <TableCell className="text-right"><Button variant="outline" size="sm" disabled={busy} onClick={() => setSelected(item)}>Remove</Button></TableCell>
                                </TableRow>)}
                                {!items.length && <TableRow><TableCell colSpan={5} className="py-8 text-center text-muted-foreground">No subscribers found.</TableCell></TableRow>}
                            </TableBody>
                        </Table>
                    </div>
                </section>
                <ConfirmDialog open={Boolean(selected)} onOpenChange={(open) => !open && !busy && setSelected(null)} title="Remove subscriber?" description={`Remove ${selected?.email ?? "this subscriber"} from the list?`} confirmLabel="Remove subscriber" destructive disabled={busy} onConfirm={remove} />
            </AdminLayout>
        </>
    );
}
