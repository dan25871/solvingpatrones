# Bitácora · Mini-entrega 2 — Strategy & Template Method

**Nombre:** Daniel (dan25871)
**Fecha:** 2026-05-28
**Mini-entrega:** 2
**Módulos refactorizados:** Descuentos (`app/Models/Discount.php`) · Reportes (`app/Reports/`)

---

## 1. ¿Qué problema de diseño identifiqué en el legacy?

### Problema A — Módulo de Descuentos

`app/Models/Discount.php` concentra tres responsabilidades distintas dentro de un solo método `apply()`: validación de condiciones del descuento, selección del algoritmo de cálculo, y en el caso `first_purchase`, una consulta directa a la base de datos. El `switch` de la línea 34 viola OCP porque agregar cualquier tipo nuevo de descuento exige abrir este archivo y modificarlo. Viola también SRP porque el modelo Discount tiene múltiples razones para cambiar: si cambia la lógica de validación, si cambia el cálculo de `bogo`, o si cambia la consulta de historial del cliente.

```php
// archivo: app/Models/Discount.php, líneas 34–66
switch ($this->type) {
    case 'percentage':
        $discount = $order->subtotal * ($this->value / 100);
        if ($this->max_discount_amount !== null) {
            $discount = min($discount, $this->max_discount_amount);
        }
        return (float) $discount;

    case 'first_purchase':
        $previousOrders = Order::where('customer_id', $order->customer_id)
            ->whereIn('status', ['delivered', 'paid', 'accepted', 'preparing', 'ready', 'picked_up'])
            ->where('id', '!=', $order->id)
            ->count();
        // ...
```

El riesgo concreto: un bug en el bloque `bogo` puede romper el caso `percentage` si se edita el método sin cuidado, y testear `percentage` de forma aislada es imposible sin pasar por el `switch` completo.

### Problema B — Módulo de Reportes

Los tres generadores (`CsvReportGenerator`, `PdfReportGenerator`, `ExcelReportGenerator`) comparten exactamente los mismos pasos 1, 2, 4 y 5 (validar, consultar datos, persistir, notificar), y solo difieren en el paso 3 (formatear). Son 4 bloques de código copiados tres veces. Cambiar la consulta de datos del paso 2 —por ejemplo agregar un filtro por vendor— obliga a modificar los tres archivos. Eso es fragilidad clásica: un cambio lógico afecta tres puntos del código.

```php
// archivo: app/Reports/CsvReportGenerator.php, líneas 8–15
// (código idéntico en Pdf y Excel)
if (empty($params['from']) || empty($params['to'])) {
    throw new \InvalidArgumentException('Date range required.');
}
$orders = \App\Models\Order::whereBetween('created_at', [$params['from'], $params['to']])
    ->with(['customer.user', 'vendor', 'items'])
    ->get();
```

---

## 2. ¿Qué patrón aplicaste y por qué resuelve este problema?

### Patrón A — Strategy (módulo de descuentos)

Strategy encapsula cada algoritmo de cálculo en su propia clase y los hace intercambiables bajo una interfaz común. Esto resuelve el OCP del switch: agregar un tipo nuevo significa crear `NuevoDescuento implements DiscountStrategy` sin tocar `Discount.php`.

Mapeo de participantes al legacy:

- `DiscountStrategy` (`app/Discounts/DiscountStrategy.php`) — interfaz común con el contrato `apply(Order): float`
- `PercentageDiscount`, `FixedAmountDiscount`, `BogoDiscount`, `FirstPurchaseDiscount`, `FreeDeliveryDiscount` — ConcreteStrategies, cada una con su lógica aislada
- `Discount` (modelo) — Context; ahora solo valida condiciones (`isValid()`) y delega el cálculo a `resolveStrategy()->apply($order)`

El método `resolveStrategy()` usa `match` en lugar del `switch` original, pero la diferencia clave es que el resultado es un objeto con comportamiento, no un bloque de código inline. Si aparece un descuento `loyalty_points` el siguiente ciclo, solo se agrega `'loyalty_points' => new LoyaltyDiscount(...)` en ese `match`.

### Patrón B — Template Method (módulo de reportes)

Template Method define el esqueleto del algoritmo en una clase base (`AbstractReportGenerator`) y deja que las subclases implementen únicamente los pasos que varían. Esto elimina los 4 bloques duplicados: la lógica de validación, consulta, persistencia y notificación vive en un solo lugar.

Mapeo de participantes al legacy:

- `AbstractReportGenerator` (`app/Reports/AbstractReportGenerator.php`) — clase abstracta con `generate()` marcado `final` para que ninguna subclase rompa el flujo
- `format(Collection): string` y `extension(): string` — métodos abstractos, los únicos pasos que varían
- `CsvReportGenerator`, `PdfReportGenerator`, `ExcelReportGenerator` — subclases concretas; cada una implementa solo esos dos métodos

---

## 3. ¿Qué patrón descartaste y por qué?

### Para el módulo de descuentos: Template Method descartado

Consideré Template Method para los descuentos porque `percentage` y `first_purchase` comparten lógica de cálculo porcentual. Pero el algoritmo completo varía entre tipos: `bogo` no aplica ningún porcentaje, `free_delivery` ignora el subtotal, `fixed_amount` usa un tope distinto. No hay un esqueleto de pasos compartido; lo que varía es el algoritmo entero, no pasos específicos de uno. Template Method requiere herencia y fijaría una jerarquía entre tipos que no tienen relación estructural real. Strategy con composición es más honesto con la variación que existe.

### Para el módulo de reportes: Strategy descartado

Consideré Strategy para los reportes porque los tres generadores podrían verse como "algoritmos intercambiables". Pero el problema real no es que el algoritmo completo varíe —los pasos 1, 2, 4 y 5 son idénticos en los tres. Si usara Strategy, esos cuatro pasos duplicados seguirían existiendo en cada clase concreta. Template Method centraliza exactamente lo que está duplicado y deja libre solo lo que genuinamente difiere. Strategy habría resuelto la extensibilidad pero no la duplicación.

---

## 4. ¿Qué trade-off acepté?

**Strategy — proliferación de clases:** Pasé de 1 archivo con un `switch` a 7 archivos (1 interfaz + 5 estrategias + Discount refactorizado). Para 5 tipos actuales es más código total. El costo se justifica cuando los tipos crecen o cuando se necesita testear cada uno de forma aislada; con dos tipos fijos y estables, un `if` simple habría sido suficiente. Acepté este costo porque el enunciado del curso anticipa que Marketing seguirá agregando tipos.

**Template Method — acoplamiento por herencia:** Las tres subclases de reporte ahora dependen de `AbstractReportGenerator`. Si la firma de `format()` necesita cambiar —por ejemplo, para recibir opciones de formato adicionales— tengo que modificar la clase base y las tres subclases. Con composición (Strategy), ese cambio solo afectaría la interfaz y quien la instancie. La jerarquía tiene exactamente 2 niveles ahora mismo, que es el límite razonable antes de que la herencia se vuelva un problema.

---

## 5. ¿Qué cambiarías si tuvieras que hacerlo de nuevo?

En `resolveStrategy()` el `match` instancia las estrategias con `new` directamente, lo que acopla `Discount` a las clases concretas. Si tuviera que hacerlo de nuevo lo haría a través del contenedor de servicios de Laravel (`app()->make(...)` con un binding por tipo), para que las estrategias sean inyectables y mockeables en tests sin necesitar la base de datos. No lo hice porque el alcance de esta entrega es el patrón, no la inyección de dependencias —eso corresponde a la entrega de DIP.
