import { claimElements, readConfig } from '../utils';
import type { CalendarConfig } from '../types';

/**
 * Renders a FullCalendar instance for every calendar element.
 */
export const calendar = {
    calendars: {} as Record<string, InstanceType<typeof FullCalendar.Calendar>>,

    /**
     * Boots a calendar for every `.wfe-calendar` element within the scope that has a configuration.
     *
     * @param scope The element or document to search in.
     */
    initialize(scope: ParentNode = document): void {
        if (typeof FullCalendar === 'undefined') {
            return;
        }

        claimElements('.wfe-calendar', scope).forEach((el) => {
            const config = readConfig<CalendarConfig>(el, `wfeCalendar${el.id}`);

            if (!config) {
                return;
            }

            this.calendars[el.id] = this.createCalendar(el, config);
        });
    },

    /**
     * Creates and renders the calendar.
     *
     * @param el     The calendar element.
     * @param config The configuration belonging to the calendar element.
     */
    createCalendar(el: HTMLElement, config: CalendarConfig): InstanceType<typeof FullCalendar.Calendar> {
        // Calendars in the Elementor or block editor are re-rendered, so remove the old instance
        this.calendars[el.id]?.destroy();

        const instance = new FullCalendar.Calendar(el, {
            headerToolbar: {
                start: 'prev next today',
                center: 'title',
                end: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth',
            },
            events: Array.isArray(config.events) ? config.events : [],
            firstDay: typeof config.firstDay === 'number' ? config.firstDay : 1,
            initialView: config.initialView ? config.initialView : 'dayGridMonth',
            locale: config.locale ? config.locale : 'en',
        });

        instance.render();

        return instance;
    },
};
