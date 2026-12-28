export const STEPS = Object.freeze({
    DEVICE_SELECT: 'DEVICE_SELECT',
    QUESTIONNAIRE: 'QUESTIONNAIRE',
    PARTS_SELECT: 'PARTS_SELECT',
    CONTACT: 'CONTACT',
    RESULT: 'RESULT',
    NOT_ELIGIBLE: 'NOT_ELIGIBLE',
});

export function createInitialState() {
    return {
        step: STEPS.DEVICE_SELECT,
        // which requests are in flight; tracked separately so one finishing never hides another
        pending: { catalog: false, variants: false, parts: false, quote: false },
        error: null, // { scope: 'catalog' | 'variants' | 'parts' | 'quote', key: i18n key }

        products: [],
        variants: [],
        search: '',
        selectedProductId: null,
        selectedVariantId: null,

        questionnaire: null,
        questionnaireStepIndex: 0,
        answers: {}, // key -> { value, checkboxes: string[] }
        needsPartsSelection: false,

        parts: [],
        partsLoaded: false,
        partsWithValuesMap: {},
        repairedPartsBefore: [],

        customer: { name: '', email: '', phoneNumber: '' },
        touched: {}, // customer fields whose validation message may be shown

        result: null,
        decision: null, // 'accepted' | 'rejected'

        // stack of { step, questionnaireStepIndex } snapshots for generic Back navigation
        history: [],
    };
}

/** Parts the customer can mark as replaced (power and repair-history pseudo-parts excluded). */
export function selectableParts(state) {
    return state.parts.filter(
        (p) =>
            String(p.product_id) === String(state.selectedProductId) &&
            p.type !== null &&
            p.type !== undefined &&
            ![0, 1].includes(Number(p.type))
    );
}

/** Completion of the whole flow (device, questions, contact), from 0 to 1. */
export function flowProgress(state) {
    const questions = state.questionnaire?.steps?.length ?? 0;
    const total = questions + 2;

    switch (state.step) {
        case STEPS.DEVICE_SELECT:
            return 0;
        case STEPS.QUESTIONNAIRE:
            return (1 + state.questionnaireStepIndex) / total;
        // questionnaireStepIndex already points at the question to resume from
        case STEPS.PARTS_SELECT:
            return (0.5 + state.questionnaireStepIndex) / total;
        case STEPS.CONTACT:
            return (1 + questions) / total;
        default:
            return 1;
    }
}

// A response for a product the customer has since moved away from.
function isStale(state, action) {
    return action.productId !== undefined && String(action.productId) !== String(state.selectedProductId);
}

function currentStepDef(state) {
    return state.questionnaire?.steps?.[state.questionnaireStepIndex] ?? null;
}

function pushHistory(state) {
    return [...state.history, { step: state.step, questionnaireStepIndex: state.questionnaireStepIndex }];
}

export function reducer(state, action) {
    switch (action.type) {
        // Starting a request clears that request's previous error; finishing one leaves errors alone.
        case 'PENDING':
            if (isStale(state, action)) return state;

            return {
                ...state,
                pending: { ...state.pending, [action.scope]: action.value },
                error: action.value && state.error?.scope === action.scope ? null : state.error,
            };

        case 'ERROR':
            if (isStale(state, action)) return state;

            return { ...state, error: { scope: action.scope, key: action.key } };

        case 'PRODUCTS_LOADED':
            return { ...state, products: action.products };

        case 'QUESTIONNAIRE_LOADED':
            return { ...state, questionnaire: action.questionnaire };

        case 'PARTS_LOADED':
            if (isStale(state, action)) return state;

            return { ...state, parts: action.parts, partsLoaded: true };

        case 'SEARCH':
            return { ...state, search: action.value };

        // productId: null returns to the model list
        case 'SELECT_PRODUCT':
            return {
                ...state,
                selectedProductId: action.productId,
                selectedVariantId: null,
                variants: [],
                parts: [],
                partsLoaded: false,
                repairedPartsBefore: [],
                pending: { ...state.pending, variants: false, parts: false },
                error: null,
            };

        case 'VARIANTS_LOADED': {
            if (isStale(state, action)) return state;

            const only = action.variants.length === 1 ? action.variants[0].id : state.selectedVariantId;

            return { ...state, variants: action.variants, selectedVariantId: only };
        }

        case 'SELECT_VARIANT':
            return { ...state, selectedVariantId: action.variantId };

        case 'GO_TO_QUESTIONNAIRE':
            return {
                ...state,
                history: pushHistory(state),
                step: STEPS.QUESTIONNAIRE,
                questionnaireStepIndex: 0,
            };

        // Records the chosen radio value only — does NOT navigate. Resets any conditional checkboxes.
        case 'SET_ANSWER':
            return {
                ...state,
                answers: { ...state.answers, [action.key]: { value: action.value, checkboxes: [] } },
                ...(action.key === 'repair_history' && action.value !== 'local'
                    ? { repairedPartsBefore: [], needsPartsSelection: false }
                    : {}),
            };

        case 'TOGGLE_CHECKBOX': {
            const existing = state.answers[action.key] ?? { value: null, checkboxes: [] };
            const checkboxes = action.checked
                ? [...existing.checkboxes, action.value]
                : existing.checkboxes.filter((v) => v !== action.value);

            return {
                ...state,
                answers: { ...state.answers, [action.key]: { ...existing, checkboxes } },
            };
        }

        case 'QUESTIONNAIRE_NEXT': {
            const step = currentStepDef(state);
            const answer = state.answers[step.key];

            if (!answer) {
                return state;
            }

            const selectedOption = step.options.find((o) => o.value === answer.value);
            const steps = state.questionnaire.steps;
            const isLastStep = state.questionnaireStepIndex >= steps.length - 1;
            const history = pushHistory(state);

            if (selectedOption?.conditional_checkboxes?.length && answer.checkboxes.length === 0) {
                return state;
            }

            if (selectedOption?.skip_to_contact) {
                return { ...state, history, step: STEPS.CONTACT };
            }

            if (selectedOption?.hard_stop) {
                return { ...state, history, step: STEPS.NOT_ELIGIBLE };
            }

            if (selectedOption?.triggers_parts_selection) {
                return {
                    ...state,
                    history,
                    needsPartsSelection: true,
                    step: STEPS.PARTS_SELECT,
                    // stash where to resume the questionnaire once parts selection is done
                    questionnaireStepIndex: isLastStep ? steps.length : state.questionnaireStepIndex + 1,
                };
            }

            if (isLastStep) {
                return { ...state, history, step: STEPS.CONTACT };
            }

            return { ...state, history, questionnaireStepIndex: state.questionnaireStepIndex + 1 };
        }

        case 'PARTS_DONE': {
            // A device with nothing to pick must not trap the customer on this step.
            const nothingToPick = state.partsLoaded && selectableParts(state).length === 0;

            if (state.needsPartsSelection && state.repairedPartsBefore.length === 0 && !nothingToPick) {
                return state;
            }

            const steps = state.questionnaire?.steps ?? [];
            const resumeIndex = state.questionnaireStepIndex;
            const history = pushHistory(state);

            if (resumeIndex >= steps.length) {
                return { ...state, history, step: STEPS.CONTACT };
            }

            return { ...state, history, step: STEPS.QUESTIONNAIRE, questionnaireStepIndex: resumeIndex };
        }

        case 'SET_PART_VALUE':
            return {
                ...state,
                partsWithValuesMap: { ...state.partsWithValuesMap, [action.partId]: action.value },
            };

        case 'SET_REPAIRED_PARTS_BEFORE':
            return { ...state, repairedPartsBefore: action.partIds };

        // Generic Back: pop the last snapshot and restore it.
        case 'BACK': {
            if (state.history.length === 0) {
                return state;
            }

            const previous = state.history[state.history.length - 1];

            return {
                ...state,
                step: previous.step,
                questionnaireStepIndex: previous.questionnaireStepIndex,
                history: state.history.slice(0, -1),
            };
        }

        case 'UPDATE_CUSTOMER':
            return { ...state, customer: { ...state.customer, ...action.customer } };

        case 'TOUCH':
            return {
                ...state,
                touched: { ...state.touched, ...Object.fromEntries(action.fields.map((field) => [field, true])) },
            };

        case 'RESULT_LOADED':
            return { ...state, history: pushHistory(state), step: STEPS.RESULT, result: action.result, decision: null };

        case 'DECIDE':
            return { ...state, decision: action.decision };

        // Keeps what is already downloaded, and the contact details, so starting over is instant.
        case 'RESTART':
            return {
                ...createInitialState(),
                products: state.products,
                questionnaire: state.questionnaire,
                customer: state.customer,
                pending: { ...createInitialState().pending, catalog: state.pending.catalog },
                error: state.error?.scope === 'catalog' ? state.error : null,
            };

        default:
            return state;
    }
}
