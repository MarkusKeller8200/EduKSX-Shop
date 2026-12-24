export type Option = { value: string; label: string };

/** Einträge einer Auswahlliste. */
export default function Options({ items }: { items: Option[] }) {
    return items.map(({ value, label }) => (
        <option key={value} value={value}>
            {label}
        </option>
    ));
}
