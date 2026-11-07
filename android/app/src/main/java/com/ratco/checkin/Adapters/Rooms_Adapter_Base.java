package com.ratco.checkin.Adapters;

import android.content.Context;
import android.content.Intent;
import android.content.res.ColorStateList;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.BaseAdapter;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.core.content.ContextCompat;

import com.ratco.checkin.Activities.RoomManager;
import com.ratco.checkin.Activities.Rooms;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.R;

import java.util.ArrayList;
import java.util.List;

/** The rooms as cards: the number, how much of the room is installed (the four device kinds) and a filter by number. */
public class Rooms_Adapter_Base extends BaseAdapter {
    private final List<Room> all;
    private final List<Room> shown = new ArrayList<>();
    private final LayoutInflater inflater;
    private final Context c;

    public Rooms_Adapter_Base(List<Room> list, Context c) {
        this.all = list;
        this.c = c;
        inflater = LayoutInflater.from(c);
        shown.addAll(list);
    }

    // only the rooms whose number contains the text
    public void filter(String text) {
        shown.clear();
        String t = text == null ? "" : text.trim();
        for (Room r : all) {
            if (t.isEmpty() || String.valueOf(r.RoomNumber).contains(t) || (r.SuiteNumber > 0 && String.valueOf(r.SuiteNumber).contains(t))
                    || (r.isSuite && "suite".contains(t.toLowerCase()))) {
                shown.add(r);
            }
        }
        notifyDataSetChanged();
    }

    @Override
    public int getCount() {
        return shown.size();
    }

    @Override
    public Object getItem(int position) {
        return shown.get(position);
    }

    @Override
    public long getItemId(int position) {
        return position;
    }

    private void mark(ImageView icon, boolean installed) {
        icon.setImageTintList(ColorStateList.valueOf(ContextCompat.getColor(c, installed ? R.color.ds_ready : R.color.ds_outline)));
    }

    @Override
    public View getView(int position, View convertView, ViewGroup parent) {
        final Room room = shown.get(position);
        if (convertView == null) {
            convertView = inflater.inflate(R.layout.room_unit, parent, false);
        }
        int installed = (room.lock == 1 ? 1 : 0) + (room.Thermostat == 1 ? 1 : 0) + (room.PowerSwitch == 1 ? 1 : 0) + (room.ZBGateway == 1 ? 1 : 0);
        boolean empty = room.isRoomUnInstalled();
        convertView.findViewById(R.id.insideLayout).setBackgroundResource(room.isSuite ? R.drawable.bg_room_card_suite : empty ? R.drawable.bg_room_card_empty : R.drawable.bg_room_card);
        TextView number = convertView.findViewById(R.id.room_unit_roomNumber);
        number.setText(room.title());
        // a long title (Suite 450) is smaller, so that every card has the same height and nothing is cut
        number.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, room.title().length() > 5 ? 15 : 22);
        String state = empty ? c.getString(R.string.room_not_installed) : c.getString(R.string.room_installed_count, installed, 4);
        if (room.isSuite) {
            state = c.getString(R.string.suite_rooms, room.suiteRooms) + "\n" + state;
        } else if (room.SuiteNumber > 0) {
            state = c.getString(R.string.in_suite, room.SuiteNumber) + " - " + state;
        }
        ((TextView) convertView.findViewById(R.id.room_unit_status)).setText(state);
        ((ImageView) convertView.findViewById(R.id.room_unit_state)).setImageResource(empty ? R.drawable.dot_off : installed == 4 ? R.drawable.dot_ready : R.drawable.dot_progress);
        mark((ImageView) convertView.findViewById(R.id.room_unit_lock), room.lock == 1);
        mark((ImageView) convertView.findViewById(R.id.room_unit_ac), room.Thermostat == 1);
        mark((ImageView) convertView.findViewById(R.id.room_unit_power), room.PowerSwitch == 1);
        mark((ImageView) convertView.findViewById(R.id.room_unit_gateway), room.ZBGateway == 1);
        convertView.setOnClickListener(v -> {
            Rooms.selectedRoom = room;
            if (room.isRoomUnInstalled() && Rooms.SelectedHome != null && Rooms.SelectedHome.Devices.size() >= 200) {
                new MessageDialog("this home has 200 or more devices \n please select empty home or create new one", "Home is Full", c);
                return;
            }
            Intent i = new Intent(c, RoomManager.class);
            i.putExtra("RoomId", all.indexOf(room));
            c.startActivity(i);
        });
        return convertView;
    }
}
