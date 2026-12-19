const roundTo = (value, decimals) => {
    const num = Number(value);
    if (!Number.isFinite(num)) {
        return 0;
    }
    const factor = 10 ** decimals;
    return Math.round((num + Number.EPSILON) * factor) / factor;
};

const round2 = (value) => roundTo(value, 2);
const round3 = (value) => roundTo(value, 3);
const round4 = (value) => roundTo(value, 4);

const moneyFormatter = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

export function registerPosCart(Alpine) {
    Alpine.data('posCart', (config = {}) => ({
        mode: config.mode ?? 'sale',
        lines: Array.isArray(config.lines) ? config.lines : [],
        payments: Array.isArray(config.payments) ? config.payments : [],
        cashMethodIds: Array.isArray(config.cashMethodIds)
            ? config.cashMethodIds.map((id) => Number(id))
            : [],
        taxRate: Number(config.taxRate ?? 0.16),
        submitting: false,

        init() {
            if (this.mode === 'sale') {
                this.syncPaymentAmounts();
            }
        },

        formatMoney(value) {
            return moneyFormatter.format(round2(value));
        },

        formatQty(value) {
            return String(round3(Math.max(Number(value) || 0, 0)));
        },

        findLineIndex(productId) {
            const id = Number(productId);
            return this.lines.findIndex((line) => Number(line.product_id) === id);
        },

        hasLine(productId) {
            return this.findLineIndex(productId) !== -1;
        },

        lineQty(productId) {
            const index = this.findLineIndex(productId);
            return index === -1 ? 0 : Number(this.lines[index].quantity || 0);
        },

        selectProduct(product) {
            const index = this.findLineIndex(product.id);

            if (this.mode === 'sale') {
                const maxStock = Number(product.max_stock ?? 0);
                if (maxStock <= 0) {
                    return;
                }

                if (index !== -1) {
                    const current = Number(this.lines[index].quantity || 0);
                    if (current >= maxStock) {
                        return;
                    }
                    this.lines[index].max_stock = maxStock;
                    this.lines[index].quantity = String(Math.min(round3(current + 1), maxStock));
                } else {
                    this.lines.push({
                        product_id: Number(product.id),
                        name: product.name,
                        quantity: maxStock >= 1 ? '1' : String(round3(maxStock)),
                        unit_price: String(product.unit_price),
                        apply_iva: Boolean(product.apply_iva),
                        max_stock: maxStock,
                    });
                }

                this.afterLinesChange();
                return;
            }

            if (index !== -1) {
                const current = Number(this.lines[index].quantity || 0);
                this.lines[index].quantity = String(round3(current + 1));
                this.afterLinesChange();
                return;
            }

            if (this.mode === 'purchase') {
                if (product.supplier_id && !this.$wire.get('supplierId')) {
                    this.$wire.set('supplierId', product.supplier_id);
                }

                const hasPackageCost = product.package_cost !== '' && product.package_cost !== null && product.package_cost !== undefined;

                this.lines.push({
                    product_id: Number(product.id),
                    supplier_id: product.supplier_id ?? null,
                    sku: product.sku ?? '',
                    name: product.name,
                    unit_type: 'piece',
                    quantity: '1',
                    unit_cost: round2(product.unit_cost ?? 0).toFixed(2),
                    piece_cost: round2(product.piece_cost ?? product.unit_cost ?? 0).toFixed(2),
                    package_cost: hasPackageCost ? round2(product.package_cost).toFixed(2) : '',
                    units_per_package: String(product.units_per_package ?? ''),
                    apply_iva: Boolean(product.apply_iva),
                });

                // Si el producto se maneja por caja (units_package), la fila nace en Caja.
                if (Number(product.units_per_package) > 0) {
                    const last = this.lines.length - 1;
                    this.lines[last].unit_type = 'package';
                    this.onUnitTypeChange(last);
                }
            } else {
                this.lines.push({
                    product_id: Number(product.id),
                    name: product.name,
                    quantity: '1',
                    unit_price: String(product.unit_price),
                    apply_iva: Boolean(product.apply_iva),
                });
            }

            this.afterLinesChange();
        },

        incrementLine(index) {
            const line = this.lines[index];
            if (!line) {
                return;
            }

            const current = Number(line.quantity || 0);
            let next = round3((Number.isFinite(current) ? current : 0) + 1);

            if (this.mode === 'sale' && line.max_stock !== undefined && line.max_stock !== null) {
                const maxStock = Number(line.max_stock);
                if (current >= maxStock) {
                    return;
                }
                next = Math.min(next, maxStock);
            }

            line.quantity = String(next);
            this.afterLinesChange();
        },

        decrementLine(index) {
            const line = this.lines[index];
            if (!line) {
                return;
            }

            const current = Number(line.quantity || 0);
            const next = round3((Number.isFinite(current) ? current : 0) - 1);

            if (next <= 0) {
                this.removeLine(index);
                return;
            }

            line.quantity = String(next);
            this.afterLinesChange();
        },

        onQuantityInput(index) {
            const line = this.lines[index];
            if (!line) {
                return;
            }

            if (this.mode === 'sale' && line.max_stock !== undefined && line.max_stock !== null) {
                const maxStock = Number(line.max_stock);
                const val = Number(line.quantity);
                if (Number.isFinite(val) && val > maxStock) {
                    line.quantity = String(round3(maxStock));
                }
            }

            this.afterLinesChange();
        },

        onUnitTypeChange(index) {
            const line = this.lines[index];
            if (!line || this.mode !== 'purchase') {
                return;
            }

            if (line.unit_type === 'package') {
                if (!(Number(line.units_per_package) > 0)) {
                    line.unit_type = 'piece';
                    return;
                }

                const hasPackageCost = line.package_cost !== '' && line.package_cost !== null && line.package_cost !== undefined;
                if (hasPackageCost) {
                    line.unit_cost = round2(line.package_cost).toFixed(2);
                } else {
                    const units = Number(line.units_per_package || 0);
                    const pieceCost = Number(line.piece_cost || 0);
                    line.unit_cost = round2(pieceCost * units).toFixed(2);
                }
            } else {
                line.unit_cost = round2(line.piece_cost ?? 0).toFixed(2);
            }

            this.afterLinesChange();
        },

        removeLine(index) {
            this.lines.splice(index, 1);
            this.afterLinesChange();
        },

        afterLinesChange() {
            if (this.mode === 'sale') {
                this.syncPaymentAmounts();
            }
        },

        lineSubtotal(line) {
            const qty = Math.max(Number(line.quantity) || 0, 0);
            const price = this.mode === 'purchase'
                ? Math.max(Number(line.unit_cost) || 0, 0)
                : Math.max(Number(line.unit_price) || 0, 0);

            return round2(qty * price);
        },

        get totals() {
            let subtotal = 0;
            let tax = 0;
            let total = 0;

            for (const line of this.lines) {
                const lineTotal = this.lineSubtotal(line);

                if (this.mode === 'sale') {
                    const lineTax = line.apply_iva ? round2((lineTotal * 16) / 116) : 0;
                    total = round2(total + lineTotal);
                    tax = round2(tax + lineTax);
                    subtotal = round2(subtotal + (lineTotal - lineTax));
                } else if (this.mode === 'purchase') {
                    subtotal = round2(subtotal + lineTotal);
                    if (line.apply_iva) {
                        tax = round2(tax + round2(lineTotal * this.taxRate));
                    }
                    total = round2(subtotal + tax);
                } else {
                    total = round2(total + lineTotal);
                    subtotal = total;
                }
            }

            return { subtotal, tax, total };
        },

        syncPaymentAmounts() {
            if (this.mode !== 'sale') {
                return;
            }

            const total = this.totals.total;

            if (this.payments.length === 1) {
                this.payments[0].amount = total.toFixed(2);
            } else if (this.payments.length === 2) {
                const first = Number(this.payments[0]?.amount || 0);
                const safeFirst = Number.isFinite(first) ? first : 0;
                this.payments[1].amount = Math.max(round2(total - safeFirst), 0).toFixed(2);
            }
        },

        addPaymentMethod() {
            if (this.payments.length < 2) {
                this.payments.push({
                    payment_method_id: '',
                    amount: '',
                    reference: '',
                    cash_received: '',
                });
                this.syncPaymentAmounts();
            }
        },

        removePaymentMethod(index) {
            if (this.payments.length > 1) {
                this.payments.splice(index, 1);
                this.syncPaymentAmounts();
            }
        },

        isCashPayment(index) {
            const methodId = Number(this.payments[index]?.payment_method_id || 0);
            return methodId > 0 && this.cashMethodIds.includes(methodId);
        },

        cashState(index) {
            const payment = this.payments[index] ?? {};
            const amount = round2(Math.max(Number(payment.amount) || 0, 0));
            const received = round2(Math.max(Number(payment.cash_received) || 0, 0));

            return {
                change: Math.max(round2(received - amount), 0),
                shortfall: Math.max(round2(amount - received), 0),
                sufficient: received >= amount && amount > 0,
            };
        },

        syncLinesFromServer(newLines) {
            this.lines = Array.isArray(newLines) ? JSON.parse(JSON.stringify(newLines)) : [];
            this.afterLinesChange();
        },

        async submitForm() {
            if (this.submitting) {
                return;
            }

            this.submitting = true;

            try {
                this.$wire.set('lines', JSON.parse(JSON.stringify(this.lines)), false);

                if (this.mode === 'sale') {
                    this.$wire.set('payments', JSON.parse(JSON.stringify(this.payments)), false);
                }

                await this.$wire.submit();
            } finally {
                this.submitting = false;
            }
        },
    }));
}
