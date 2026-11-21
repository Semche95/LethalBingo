import { Controller } from '@hotwired/stimulus'
import { postJson } from '../../csrf_post'
import { debounce } from '../../utils'

export default class extends Controller<HTMLDivElement> {
    static override targets = ['notes', 'status', 'panel', 'toggle', 'token']
    static override values = {
        gameId: Number,
        saveUrl: String,
        savingLabel: String,
        savedLabel: String,
        autosavedLabel: String,
        errorLabel: String,
        showLabel: String,
        hideLabel: String,
    }

    declare readonly notesTarget: HTMLTextAreaElement
    declare readonly statusTarget: HTMLDivElement
    declare readonly panelTarget: HTMLDivElement
    declare readonly toggleTarget: HTMLButtonElement
    declare readonly tokenTarget: HTMLInputElement
    declare readonly gameIdValue: number
    declare readonly saveUrlValue: string
    declare readonly savingLabelValue: string
    declare readonly savedLabelValue: string
    declare readonly autosavedLabelValue: string
    declare readonly errorLabelValue: string
    declare readonly showLabelValue: string
    declare readonly hideLabelValue: string

    private resizeObserver: ResizeObserver | null = null
    private readonly debouncedSaveNotes = debounce(() => this.doSaveNotes(), 100)
    private readonly debouncedSaveTextareaHeight = debounce(() => this.doSaveTextareaHeight(), 50)

    private get panelStorageKey(): string {
        return `game-notes-panel-${this.gameIdValue}`
    }

    private get heightStorageKey(): string {
        return `game-notes-height-${this.gameIdValue}`
    }

    saveNotes(): void {
        this.debouncedSaveNotes()
        this.statusTarget.textContent = this.savingLabelValue
    }

    private async doSaveNotes(): Promise<void> {
        try {
            await postJson(this.saveUrlValue, this.tokenTarget.value, {
                notes: this.notesTarget.value,
            })

            this.statusTarget.textContent = this.savedLabelValue

            // Reset status message after 3 seconds
            setTimeout(() => {
                this.statusTarget.textContent = this.autosavedLabelValue
            }, 3000)
        } catch (error) {
            this.statusTarget.textContent = this.errorLabelValue
        }
    }

    saveTextareaHeight(): void {
        this.debouncedSaveTextareaHeight()
    }

    private doSaveTextareaHeight(): void {
        // Get the computed height to ensure we get the actual rendered height
        localStorage.setItem(this.heightStorageKey, window.getComputedStyle(this.notesTarget).height)
    }

    override connect(): void {
        this.setPanelVisible(localStorage.getItem(this.panelStorageKey) === 'visible')

        // Restore textarea height if saved
        const savedHeight = localStorage.getItem(this.heightStorageKey)
        if (savedHeight) {
            this.notesTarget.style.height = savedHeight
        }

        // Initialize ResizeObserver to detect height changes
        this.resizeObserver = new ResizeObserver(this.debouncedSaveTextareaHeight)
        this.resizeObserver.observe(this.notesTarget)
    }

    override disconnect(): void {
        this.debouncedSaveNotes.cancel()
        this.debouncedSaveTextareaHeight.cancel()

        // Clean up ResizeObserver
        if (this.resizeObserver) {
            this.resizeObserver.disconnect()
            this.resizeObserver = null
        }
    }

    togglePanel(event: Event): void {
        if (event.currentTarget === this.toggleTarget) {
            this.setPanelVisible(!this.panelTarget.classList.contains('show'))
        }
    }

    private setPanelVisible(visible: boolean): void {
        this.panelTarget.classList.toggle('show', visible)
        this.toggleTarget.setAttribute('aria-expanded', String(visible))
        this.toggleTarget.setAttribute('title', visible ? this.hideLabelValue : this.showLabelValue)
        localStorage.setItem(this.panelStorageKey, visible ? 'visible' : 'hidden')
    }
}
