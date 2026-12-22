export function MarkerFilterGroup({
    items,
    selectedValues = [],
    onChange,
    ariaLabel,
    allLabel = "All",
}) {
    const selectValue = (value) => {
        if (value === null) {
            onChange([]);
            return;
        }

        onChange(
            selectedValues.includes(value)
                ? selectedValues.filter((selected) => selected !== value)
                : [...selectedValues, value],
        );
    };

    const renderItem = ({ value, label, disabled = false, badge }) => {
        const selected = value === null
            ? selectedValues.length === 0
            : selectedValues.includes(value);

        return (
            <button
                key={value ?? "all"}
                type="button"
                aria-pressed={selected}
                disabled={disabled}
                onClick={() => selectValue(value)}
                className={`group inline-flex min-h-9 items-center px-2 font-sans text-sm text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring ${
                    disabled ? "cursor-not-allowed opacity-50" : ""
                }`}
            >
                <span
                    className={`relative isolate inline-block before:pointer-events-none before:absolute before:inset-x-[-3px] before:bottom-0 before:z-0 before:h-[0.8em] before:origin-left before:rotate-[-1.5deg] before:bg-marker-highlight before:transition-transform before:duration-200 group-hover:before:scale-x-100 group-focus-visible:before:scale-x-100 ${
                        selected ? "before:scale-x-100" : "before:scale-x-0"
                    }`}
                >
                    <span className="relative z-10">
                        {label}
                        {badge && <span className="ml-1 font-mono text-[9px] text-muted-foreground">{badge}</span>}
                    </span>
                </span>
            </button>
        );
    };

    return (
        <div role="group" aria-label={ariaLabel} className="flex flex-wrap items-center gap-2">
            {renderItem({ value: null, label: allLabel })}
            {items.map(renderItem)}
        </div>
    );
}
