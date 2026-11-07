package com.ratco.checkin.Adapters;

import android.content.Context;
import android.graphics.PorterDuff;
import android.graphics.drawable.GradientDrawable;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.core.content.ContextCompat;

import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.RoomEvents;
import com.ratco.checkin.R;

import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.List;
import java.util.Locale;

/** The cards of the rooms: the number, the state of the room, the last thing that happened in it (with the icon of the device) and the state of its devices. */
public class Rooms_Adapter_Base extends BaseAdapter {
    public final List<Room> list;
    private final LayoutInflater inflater;
    private final Context c;
    private final SimpleDateFormat clock = new SimpleDateFormat("HH:mm:ss", Locale.getDefault());

    public Rooms_Adapter_Base(List<Room> list, Context c) {
        this.list = list;
        this.c = c;
        inflater = LayoutInflater.from(c);
    }

    @Override
    public int getCount() {
        return list.size();
    }

    @Override
    public Object getItem(int position) {
        return list.get(position);
    }

    @Override
    public long getItemId(int position) {
        return position;
    }

    private int color(int res) {
        return ContextCompat.getColor(c, res);
    }

    private void tint(ImageView view, int colorRes, boolean show) {
        // a hidden icon keeps its place: the cards of a row have the same height
        view.setVisibility(show ? View.VISIBLE : View.INVISIBLE);
        view.setColorFilter(color(colorRes), PorterDuff.Mode.SRC_IN);
    }

    static int iconOf(RoomEvents.Kind kind) {
        switch (kind) {
            case DOOR:
                return R.drawable.ic_ev_door;
            case WINDOW:
                return R.drawable.ic_ev_window;
            case MOTION:
                return R.drawable.ic_ev_motion;
            case LOCK:
                return R.drawable.ic_ev_lock;
            case POWER:
                return R.drawable.ic_ev_power;
            case AC:
                return R.drawable.ic_ev_ac;
            case LIGHT:
                return R.drawable.ic_ev_light;
            case SERVICE:
                return R.drawable.ic_ev_service;
            case CURTAIN:
                return R.drawable.ic_ev_curtain;
            case CONNECTION:
                return R.drawable.ic_ev_wifi;
            default:
                return R.drawable.ic_ev_other;
        }
    }

    @Override
    public View getView(int position, View convertView, ViewGroup parent) {
        Room room = list.get(position);
        if (convertView == null) {
            convertView = inflater.inflate(R.layout.room_card, parent, false);
        }
        TextView number = convertView.findViewById(R.id.room_unit_roomNumber);
        TextView status = convertView.findViewById(R.id.room_unit_status);
        ImageView eventIcon = convertView.findViewById(R.id.room_unit_eventIcon);
        TextView eventText = convertView.findViewById(R.id.room_unit_eventText);
        TextView eventTime = convertView.findViewById(R.id.room_unit_eventTime);
        ImageView door = convertView.findViewById(R.id.room_unit_door);
        ImageView power = convertView.findViewById(R.id.room_unit_power);
        ImageView presence = convertView.findViewById(R.id.room_unit_presence);
        ImageView ac = convertView.findViewById(R.id.room_unit_ac);
        ImageView lock = convertView.findViewById(R.id.room_unit_lock);

        number.setText(String.valueOf(room.RoomNumber));

        // the state of the room
        int statusColor;
        String statusText;
        switch (room.roomStatus) {
            case 1:
                statusText = "Ready";
                statusColor = R.color.ds_ready;
                break;
            case 2:
                statusText = "Occupied";
                statusColor = R.color.ds_info;
                break;
            case 3:
                statusText = "Needs preparation";
                statusColor = R.color.ds_progress;
                break;
            case 4:
                statusText = "Maintenance";
                statusColor = R.color.ds_urgent;
                break;
            default:
                statusText = "-";
                statusColor = R.color.ds_outline;
        }
        status.setText(statusText);
        ((GradientDrawable) status.getBackground().mutate()).setColor(color(statusColor));

        // what happened last
        RoomEvents.Entry e = RoomEvents.get(room.RoomNumber);
        if (e == null) {
            eventIcon.setImageResource(R.drawable.ic_ev_other);
            eventIcon.setColorFilter(color(R.color.ds_text_secondary), PorterDuff.Mode.SRC_IN);
            eventText.setText("No activity yet");
            eventText.setTextColor(color(R.color.ds_text_secondary));
            eventTime.setText("");
        } else {
            eventIcon.setImageResource(iconOf(e.kind));
            eventIcon.setColorFilter(color(R.color.ds_accent_text), PorterDuff.Mode.SRC_IN);
            eventText.setText(e.text);
            eventText.setTextColor(color(R.color.ds_text));
            eventTime.setText(clock.format(new Date(e.time)));
        }

        // the devices of the room
        tint(door, room.doorStatus == 0 ? R.color.ds_text_secondary : (room.doorStatus == 1 ? R.color.ds_progress : R.color.ds_urgent), room.isHasDoorSensor());
        tint(power, room.powerStatus == 2 ? R.color.ds_ready : (room.powerStatus == 1 ? R.color.ds_progress : R.color.ds_text_secondary), room.isHasPower());
        tint(presence, room.ClientIn == 1 ? R.color.ds_info : R.color.ds_text_secondary, room.isHasMotion());
        tint(ac, R.color.ds_text_secondary, room.isHasAC() || room.isHasIRControl());
        tint(lock, R.color.ds_text_secondary, room.isHasLock());
        return convertView;
    }
}
