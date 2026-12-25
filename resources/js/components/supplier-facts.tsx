export type SupplierInfo = {
    name: string;
    website_url: string | null;
    customer_number: string | null;
    order_email: string | null;
};

/** Was der Einkauf zum Bestellen beim Lieferanten braucht. */
export default function SupplierFacts({
    supplier,
}: {
    supplier: SupplierInfo;
}) {
    const { website_url, customer_number, order_email } = supplier;
    if (!website_url && !customer_number && !order_email) {
        return null;
    }

    return (
        <dl className="grid max-w-2xl gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
            {website_url ? (
                <div className="contents">
                    <dt className="font-semibold">Webshop</dt>
                    <dd>
                        <a
                            className="break-all underline"
                            href={website_url}
                            target="_blank"
                            rel="noreferrer"
                        >
                            {website_url}
                        </a>
                    </dd>
                </div>
            ) : null}
            {order_email ? (
                <div className="contents">
                    <dt className="font-semibold">E-Mail</dt>
                    <dd className="break-all">{order_email}</dd>
                </div>
            ) : null}
            {customer_number ? (
                <div className="contents">
                    <dt className="font-semibold">Unsere Kundennummer</dt>
                    <dd>{customer_number}</dd>
                </div>
            ) : null}
        </dl>
    );
}
