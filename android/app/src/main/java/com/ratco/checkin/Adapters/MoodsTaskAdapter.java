package com.ratco.checkin.Adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;


import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.ratco.checkin.R;
import com.thingclips.smart.scene.model.NormalScene;

import java.util.List;

public class MoodsTaskAdapter extends RecyclerView.Adapter<MoodsTaskAdapter.Holder> {

    List<NormalScene> moods;
    View.OnClickListener moodSelectListener;

    public MoodsTaskAdapter(List<NormalScene> moods, View.OnClickListener moodSelectListener) {
        this.moods = moods;
        this.moodSelectListener = moodSelectListener;
    }

    @NonNull
    @Override
    public Holder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View view = LayoutInflater.from(parent.getContext()).inflate(R.layout.mood_unit_task,parent,false);
        return new Holder(view);
    }

    @Override
    public void onBindViewHolder(@NonNull Holder holder, int position) {
        NormalScene mood = moods.get(position);
        holder.name.setText(mood.getName());
        holder.name.setOnClickListener(moodSelectListener);
    }

    @Override
    public int getItemCount() {
        return moods.size();
    }

    public static class Holder extends RecyclerView.ViewHolder {
        Button name;
        public Holder(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.name);
        }
    }
}
