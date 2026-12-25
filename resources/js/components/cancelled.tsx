/** Zusatz zur Menge, wenn ein Teil storniert ist. */
export default function Cancelled({ quantity }: { quantity: number }) {
    return quantity > 0 ? (
        <span className="block text-sm text-muted-foreground">
            {quantity} storniert
        </span>
    ) : null;
}
