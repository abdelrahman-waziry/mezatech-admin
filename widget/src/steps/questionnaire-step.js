import { html, nothing } from 'lit';
import { backButton, heading, optionCard, primaryButton, stepForm } from './shared.js';

export function questionnaireStep(ctx) {
    const { state, dispatch, t, translateStep, autoAdvance } = ctx;
    const steps = state.questionnaire?.steps ?? [];
    const step = steps[state.questionnaireStepIndex];

    if (!step) {
        return html`<p>${t('loading-questionnaire')}</p>`;
    }

    const { title, question, options } = translateStep(step);
    const answer = state.answers[step.key];
    const followUps = options.find((o) => o.value === answer?.value)?.conditional_checkboxes ?? [];
    const canContinue = Boolean(answer && (!followUps.length || answer.checkboxes.length > 0));

    return stepForm(
        () => dispatch({ type: 'QUESTIONNAIRE_NEXT' }),
        html`
            ${heading(
                title,
                question,
                null,
                html`<span>${t('step')} ${state.questionnaireStepIndex + 1} ${t('of')} ${steps.length}</span>`
            )}

            <div class="ti-options" role="radiogroup" aria-label=${question}>
                ${options.map((option) =>
                    optionCard({
                        type: 'radio',
                        name: step.key,
                        label: option.label,
                        checked: answer?.value === option.value,
                        onPointerDown: autoAdvance.pointerDown,
                        onChange: () => {
                            dispatch({ type: 'SET_ANSWER', key: step.key, value: option.value });
                            if (!option.conditional_checkboxes?.length) autoAdvance.answered();
                        },
                    })
                )}
            </div>

            ${followUps.length
                ? html`
                      <div class="ti-followups" role="group" aria-labelledby="ti-followups-label">
                          <p class="ti-label" id="ti-followups-label">${t('select-issues')}</p>
                          ${followUps.map((checkbox) =>
                              optionCard({
                                  type: 'checkbox',
                                  name: `${step.key}-issues`,
                                  label: checkbox.label,
                                  checked: answer.checkboxes.includes(checkbox.value),
                                  onChange: (checked) =>
                                      dispatch({ type: 'TOGGLE_CHECKBOX', key: step.key, value: checkbox.value, checked }),
                              })
                          )}
                      </div>
                  `
                : nothing}

            <div class="ti-actions" part="actions">
                ${backButton(ctx)} ${primaryButton(t('next'), { disabled: !canContinue })}
            </div>
        `
    );
}
