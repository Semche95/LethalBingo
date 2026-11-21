import { Controller } from '@hotwired/stimulus'
import { initTooltips, focusFirstInput } from '../../utils'

/* stimulusFetch: 'lazy' */
export default class extends Controller<HTMLDivElement> {
    static override targets = ['bingo', 'group']

    declare readonly bingoTarget: HTMLDivElement
    // Group field, administrator only: a referee only gets the rules of their group.
    declare readonly groupTarget: HTMLSelectElement
    declare readonly hasGroupTarget: boolean

    override connect() {
        // Focus the first input field in the form
        focusFirstInput(this.element)
        this.filterRules()
    }

    bingoTargetConnected() {
        initTooltips(this.bingoTarget)
    }

    // Shows only the rules of the chosen group, and unchecks the others:
    // a bingo applies the rules of its own group.
    filterRules() {
        if (!this.hasGroupTarget) {
            return
        }

        const groupId = this.groupTarget.value
        for (const input of this.element.querySelectorAll<HTMLInputElement>('input[data-group-id]')) {
            const shown = input.dataset.groupId === groupId
            if (!shown) {
                input.checked = false
            }
            input.closest('.form-selectgroup-item')?.classList.toggle('d-none', !shown)
        }
    }
}
