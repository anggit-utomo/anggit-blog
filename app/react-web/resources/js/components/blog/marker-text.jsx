import { cn } from "@/lib/utils";

export function MarkerText({
    children,
    color,
    style = "stroke",
    pulse = false,
    active = false,
    className,
}) {
    const wave = style === "wave";

    return (
        <span
            style={color ? { "--marker-color": color } : undefined}
            className={cn(
                wave
                    ? cn(
                          "underline decoration-2 decoration-transparent decoration-wavy underline-offset-4 transition-[text-decoration-color] duration-200 hover:decoration-[var(--marker-color,var(--color-marker-highlight))]",
                          active &&
                              "decoration-[var(--marker-color,var(--color-marker-highlight))]",
                          pulse && "marker-wave-pulse",
                      )
                    : cn(
                          "relative isolate inline-block before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:bg-[var(--marker-color,var(--color-marker-highlight))] before:transition-transform before:duration-200 hover:before:scale-x-100",
                          active ? "before:scale-x-100" : "before:scale-x-0",
                      ),
                className,
            )}
        >
            {wave ? children : <span className="relative z-10">{children}</span>}
        </span>
    );
}
