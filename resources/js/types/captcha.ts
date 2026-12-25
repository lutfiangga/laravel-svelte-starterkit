/** Null while no captcha keys are set in .env. */
export type CaptchaWidget = {
    siteKey: string;
    script: string;
    /** Name of the provider's object on window. */
    global: string;
};
