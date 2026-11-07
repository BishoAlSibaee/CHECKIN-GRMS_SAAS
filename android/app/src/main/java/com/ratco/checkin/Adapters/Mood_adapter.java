package com.ratco.checkin.Adapters;

import android.app.Activity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.R;
import com.ratco.checkin.Activities.Moods;

import java.util.List;

public class Mood_adapter extends RecyclerView.Adapter<Mood_adapter.Holder> {

    List<Mood> list;

    public Mood_adapter(List<Mood> list) {
        this.list = list;
    }

    @NonNull
    @Override
    public Holder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View view = LayoutInflater.from(parent.getContext()).inflate(R.layout.mood_unit, parent, false);
        return new Holder(view);
    }

    @Override
    public void onBindViewHolder(@NonNull Holder holder, int position) {
        Mood m = list.get(position);
        holder.name.setText(m.getName());
        if (m.getScene().isEnabled()) {
            holder.active.setImageResource(R.drawable.dot_ready);
        }
        else {
            holder.active.setImageResource(R.drawable.dot_off);
        }
        holder.itemView.setOnClickListener(Moods.makeAdapterListener((Activity) holder.itemView.getContext(),m));
    }

    @Override
    public int getItemCount() {
        return list.size();
    }

    public class Holder extends RecyclerView.ViewHolder {
        TextView name;
        ImageView active;
        public Holder(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.textView49);
            active = itemView.findViewById(R.id.imageView9);
        }
    }
}
