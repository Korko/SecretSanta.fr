// The last draw made from this browser: what its organizer needs to correct their address without anyone's link
// (see FixOrganizerController::fromSameBrowser). No name nor address, and nothing once the event is over
import { ymd } from './helpers.js';

const KEY = 'madeDraw';

// Blocked, full or emptied, the browser is like any other one: /fix asks for the link of a participant
const attempt = callback => {
    try {
        return callback();
    } catch {
        return null;
    }
};

// { id, token, secret } of the tracking, at: when it was made, until: the date of the event
export const rememberDraw = draw => attempt(() => localStorage.setItem(KEY, JSON.stringify(draw)));

export const forgetDraw = () => attempt(() => localStorage.removeItem(KEY));

export const madeDraw = () => {
    const draw = attempt(() => JSON.parse(localStorage.getItem(KEY)));
    if (!draw || draw.until < ymd()) {
        forgetDraw();
        return null;
    }
    return draw;
};
