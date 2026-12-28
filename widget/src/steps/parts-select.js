import { html, nothing } from 'lit';
import { selectableParts } from '../state-machine.js';
import { backButton, errorBanner, heading, optionCard, primaryButton, skeleton, stepForm } from './shared.js';

export function partsSelectStep(ctx) {
    const { state, dispatch, t } = ctx;
    const parts = selectableParts(state);
    const isSelected = (part) => state.repairedPartsBefore.some((id) => String(id) === String(part.id));
    const nothingToPick = state.partsLoaded && parts.length === 0;

    function toggle(part, checked) {
        const others = state.repairedPartsBefore.filter((id) => String(id) !== String(part.id));
        dispatch({ type: 'SET_REPAIRED_PARTS_BEFORE', partIds: checked ? [...others, part.id] : others });
    }

    return stepForm(
        () => dispatch({ type: 'PARTS_DONE' }),
        html`
            ${heading(t('repair-details'), t('repaired-parts'), t('repair-subtitle'))}
            ${errorBanner(ctx, ['parts'])}
            ${state.pending.parts ? skeleton(ctx, 3) : nothing}
            ${nothingToPick ? html`<p class="ti-empty">${t('no-parts')}</p>` : nothing}

            <div class="ti-options" role="group" aria-label=${t('repaired-parts')}>
                ${parts.map((part) =>
                    optionCard({
                        type: 'checkbox',
                        name: 'repaired-parts',
                        label: part.name,
                        checked: isSelected(part),
                        onChange: (checked) => toggle(part, checked),
                    })
                )}
            </div>

            <div class="ti-actions" part="actions">
                ${backButton(ctx)}
                ${primaryButton(t('continue'), { disabled: !nothingToPick && state.repairedPartsBefore.length === 0 })}
            </div>
        `
    );
}
