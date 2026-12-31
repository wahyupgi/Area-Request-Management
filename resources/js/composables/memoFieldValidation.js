/**
 * Check whether a single scalar field or table cell value is filled and valid for its type.
 */
export const isMemoValueValid = (value, type = 'text') => {
    if (value === undefined || value === null) return false;
    const text = String(value).trim();
    if (!text) return false;

    if (type === 'number') {
        const parsed = Number(value);
        return Number.isFinite(parsed) && parsed >= 0;
    }

    if (type === 'date') {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(text)) return false;
        const [year, month, day] = text.split('-').map(Number);
        const date = new Date(Date.UTC(year, month - 1, day));
        return (
            !Number.isNaN(date.getTime())
            && date.getUTCFullYear() === year
            && date.getUTCMonth() === month - 1
            && date.getUTCDate() === day
        );
    }

    return true;
};

/**
 * Check whether a memo schema field (scalar or table) has valid filled content.
 */
export const isMemoFieldValid = (item, field) => {
    if (!item || !field) return false;

    if (field.type === 'table') {
        const rows = item[field.key];
        if (!Array.isArray(rows) || rows.length === 0) return false;
        return rows.every((row) =>
            (field.columns || []).every((col) => isMemoValueValid(row?.[col.key], col.type))
        );
    }

    return isMemoValueValid(item[field.key], field.type);
};

/**
 * Automatically clear client and server validation errors for fields whose values are now valid.
 */
export const clearValidMemoErrors = ({ form, items, schema, fieldErrors = null }) => {
    const schemaList = schema || [];
    const itemList = items || [];
    const nextFieldErrors = fieldErrors?.value ? { ...fieldErrors.value } : null;
    let fieldErrorsChanged = false;

    itemList.forEach((item, itemIndex) => {
        schemaList.forEach((field) => {
            const serverKey = `field_values.items.${itemIndex}.${field.key}`;
            if (isMemoFieldValid(item, field)) {
                const clientKey = `${itemIndex}.${field.key}`;
                if (nextFieldErrors && nextFieldErrors[clientKey]) {
                    delete nextFieldErrors[clientKey];
                    fieldErrorsChanged = true;
                }
                if (form?.errors?.[serverKey]) {
                    form.clearErrors(serverKey);
                }
            }

            if (field.type === 'table' && nextFieldErrors) {
                const rows = Array.isArray(item?.[field.key]) ? item[field.key] : [];
                rows.forEach((row, rowIndex) => {
                    (field.columns || []).forEach((col) => {
                        const cellKey = `${itemIndex}.${field.key}.${rowIndex}.${col.key}`;
                        if (nextFieldErrors[cellKey] && isMemoValueValid(row?.[col.key], col.type)) {
                            delete nextFieldErrors[cellKey];
                            fieldErrorsChanged = true;
                        }
                    });
                });
            }
        });
    });

    if (fieldErrorsChanged && fieldErrors) {
        fieldErrors.value = nextFieldErrors;
    }
};
