const statusStyles = {
    PUBLISHED: "text-emerald-700 decoration-emerald-600",
    DRAFT: "text-muted-foreground decoration-muted-foreground",
    SCHEDULED: "text-amber-700 decoration-amber-600",
};

export function AdminStatusLabel({ status }) {
    const normalizedStatus = status?.toUpperCase() || "DRAFT";

    return (
        <span
            className={`font-mono text-[10px] font-medium underline decoration-2 decoration-wavy underline-offset-4 ${
                statusStyles[normalizedStatus] ?? statusStyles.DRAFT
            }`}
        >
            {normalizedStatus}
        </span>
    );
}
