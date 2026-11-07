package com.ratco.checkin.Classes;

import android.content.Context;

import com.ratco.checkin.R;

/** The color of the status of a room (1 ready, 2 occupied/urgent, 3 info, 4 other), from the tokens of the design (they follow the dark mode). */
public class RoomColors {
    public static int status(Context context, int roomStatus) {
        switch (roomStatus) {
            case 1:
                return context.getColor(R.color.ds_ready);
            case 2:
                return context.getColor(R.color.ds_urgent);
            case 3:
                return context.getColor(R.color.ds_info);
            default:
                return context.getColor(R.color.ds_text_secondary);
        }
    }
}
