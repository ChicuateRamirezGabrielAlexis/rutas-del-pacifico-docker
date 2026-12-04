#!/usr/bin/env python3
"""
Módulo auxiliar en Python 3 para Rutas del Pacífico.
Recibe un payload JSON por stdin con datos de cotización y devuelve
el desglose financiero (subtotal, IVA 16%, total y descuento corporativo).
"""
import json
import sys


def calculate_summary(payload: dict) -> dict:
    unit_price = float(payload.get("unit_price", 0.0))
    quantity = max(1, int(payload.get("quantity", 1)))
    subtotal = unit_price * quantity

    # Descuento empresarial automático a partir de 5 pasajeros o unidades
    discount_rate = 0.08 if quantity >= 5 else 0.0
    discount = round(subtotal * discount_rate, 2)
    taxable = round(subtotal - discount, 2)
    iva = round(taxable * 0.16, 2)
    total = round(taxable + iva, 2)

    return {
        "engine": "python3",
        "quantity": quantity,
        "subtotal_mxn": round(subtotal, 2),
        "discount_rate": discount_rate,
        "discount_mxn": discount,
        "iva_mxn": iva,
        "total_mxn": total,
    }


def main() -> None:
    try:
        raw = sys.stdin.read().strip()
        payload = json.loads(raw) if raw else {}
        print(json.dumps(calculate_summary(payload), ensure_ascii=False))
    except Exception as exc:
        print(json.dumps({"error": str(exc)}), file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
