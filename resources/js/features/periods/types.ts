/**
 * An academic or training period as `organizations/periods/index` sends it
 * (ORG-03, ORG-14). Dates are calendar dates, "YYYY-MM-DD".
 */
export type AcademicPeriod = {
    /** Public id. */
    id: string;
    name: string;
    startsOn: string;
    endsOn: string;
    gradesCloseOn: string;
};
