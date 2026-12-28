const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const EGYPT_PHONE_RE = /^(010|011|012|015)\d{8}$/;

export const CUSTOMER_FIELDS = ['name', 'email', 'phoneNumber'];

/** Vendor pattern (matched against the whole number), or null for the built-in Egyptian mobile rule. */
export function compilePhonePattern(pattern) {
    if (!pattern) return null;

    try {
        return new RegExp(`^(?:${pattern})$`);
    } catch {
        console.warn('[trade-in-calculator] Ignored an invalid phone-pattern:', pattern);
        return null;
    }
}

/** Accepts numbers as people type them: Arabic digits, spaces, dashes and, for Egypt, +20. */
export function normalizePhone(value, pattern = null) {
    const phone = String(value ?? '')
        .replace(/[٠-٩]/g, (digit) => digit.charCodeAt(0) - 0x0660)
        .replace(/[۰-۹]/g, (digit) => digit.charCodeAt(0) - 0x06f0)
        .replace(/[\s\-().\u200e\u200f\u202a-\u202e\u2066-\u2069]/g, '');

    return pattern ? phone : phone.replace(/^(?:\+|00)20(?=1[0125]\d{8}$)/, '0');
}

/** Names of the fields that still need fixing. */
export function invalidCustomerFields(customer, pattern = null) {
    const valid = {
        name: Boolean(customer.name?.trim()),
        email: EMAIL_RE.test(customer.email?.trim() ?? ''),
        phoneNumber: (pattern ?? EGYPT_PHONE_RE).test(normalizePhone(customer.phoneNumber, pattern)),
    };

    return CUSTOMER_FIELDS.filter((field) => !valid[field]);
}
