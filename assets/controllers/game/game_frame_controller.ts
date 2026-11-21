import { Controller } from '@hotwired/stimulus'
import { hideModal, initTooltips, showToast } from '../../utils'
import { ActionEvent } from '@hotwired/stimulus/dist/types/core/action_event'
import { Component, getComponent } from '@symfony/ux-live-component'
import { watchWakeUps } from '../../wake_up'

/* stimulusFetch: 'lazy' */
export default class extends Controller<HTMLDivElement> {
    static override targets = ['bingo']
    static override values = {
        mercureUrl: String,
        leaveUrl: String,
    }

    declare readonly mercureUrlValue: string
    declare readonly leaveUrlValue: string
    private component!: Component
    private es!: EventSource
    private openedUrl = ''
    // Watched here rather than in the timer, which is gone once the game is over.
    private stopWakeUpWatch: (() => void) | null = null

    override async initialize() {
        this.component = await getComponent(this.element)
    }

    private readonly onWakeUp = (): void => {
        this.reconnect()
    }

    override connect() {
        this.openEventSource()

        this.stopWakeUpWatch = watchWakeUps(this.onWakeUp)
    }

    override disconnect() {
        this.es.close()

        this.stopWakeUpWatch?.()
        this.stopWakeUpWatch = null
    }

    private openEventSource() {
        let hasBeenOpen = false

        this.openedUrl = this.mercureUrlValue
        this.es = new EventSource(this.openedUrl)
        this.es.onopen = () => {
            // The browser reconnected by itself: messages sent meanwhile are lost.
            if (hasBeenOpen) {
                this.refreshGame()
            }
            hasBeenOpen = true
        }
        this.es.onmessage = async (event) => {
            const eventData = JSON.parse(event.data)
            if (eventData.event === 'gameLinkRevoked') {
                this.leaveRevokedLink()
                return
            }
            this.component.emit(eventData.event, { serverTime: eventData.serverTime })
        }
    }

    // A referee page that missed the revocation (sleep, network loss) is still
    // subscribed to the old topic: once the reloaded game renders the new
    // topic, follow it. A player page is refused with a 404 and never gets here.
    mercureUrlValueChanged() {
        if (!this.es || this.openedUrl === this.mercureUrlValue) {
            return
        }
        this.es.close()
        this.openEventSource()
    }

    // After a sleep or a network loss the connection may be dead without the
    // browser noticing, and messages sent meanwhile (pause, stop, validated
    // square...) were missed: reopen it first, then reload the whole game state.
    private reconnect() {
        this.es.close()
        this.openEventSource()
        this.refreshGame()
    }

    // The link of the game was regenerated: the page reloads on the old link,
    // which is now a 404 for the players. A referee goes back to the game page,
    // on its new link.
    private leaveRevokedLink() {
        this.es.close()
        if (this.leaveUrlValue) {
            window.location.assign(this.leaveUrlValue)
        } else {
            window.location.reload()
        }
    }

    private refreshGame() {
        this.component?.emit('gameFrameRefresh', {})
    }

    // The saved values close the points modal, with a toast to confirm them.
    onPointsSaved(event: CustomEvent<{ flash: { type: string; message: string } }>) {
        hideModal('game-points-modal')
        showToast(event.detail.flash.message, event.detail.flash.type)
    }

    // TODO
    refreshTooltips() {
        document.querySelectorAll('.tooltip[role="tooltip"]').forEach((elem) => elem.remove())
        initTooltips(this.element)
    }

    scrollToSquare(event: ActionEvent) {
        event.preventDefault()

        const row = ~~event?.params?.row
        const col = ~~event?.params?.col

        window.scrollTo(0, 0)

        const targetDiv = document.getElementById('square' + String(row) + String(col))
        if (!targetDiv) {
            return
        }
        setTimeout(() => {
            targetDiv.classList.add('blink')
            setTimeout(() => {
                targetDiv.classList.remove('blink')
            }, 1000)
        }, 400)
    }
}
