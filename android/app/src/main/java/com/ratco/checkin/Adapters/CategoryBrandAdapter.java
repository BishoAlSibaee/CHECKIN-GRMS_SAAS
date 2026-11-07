package com.ratco.checkin.Adapters;

import android.app.Activity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.ratco.checkin.Activities.IRManagerActivity;
import com.ratco.checkin.R;
import com.ratco.checkin.Classes.IRBrand;
import com.ratco.checkin.Classes.IRIndex;
import com.ratco.checkin.Classes.IRManager;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.GetCategoryBrandIndexesCallback;

import java.util.List;

public class CategoryBrandAdapter extends RecyclerView.Adapter<CategoryBrandAdapter.HOLDER> {

    List<IRBrand> brands;
    String token;
    IRManager manager;

    public CategoryBrandAdapter(List<IRBrand> brands,IRManager manager,String token) {
        this.brands = brands;
        this.manager = manager;
        this.token = token;
    }


    @NonNull
    @Override
    public HOLDER onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.ir_brand_unit,parent,false);
        return new HOLDER(v);
    }

    @Override
    public void onBindViewHolder(@NonNull HOLDER holder, int position) {
        IRBrand brand = brands.get(position);
        holder.name.setText(brand.brand_name);
        holder.id.setText(String.valueOf(brand.brand_id));
        holder.itemView.setOnClickListener(v -> {
            Activity act = (Activity) holder.itemView.getContext();
            IRManagerActivity a = (IRManagerActivity) act;
            a.selectedBrand = brand;
            IRManager.brand = brand;
            if (a.selectedBrand.indexes != null) {
                a.showIndexes(a.selectedBrand,a.selectedBrand.indexes,token);
            }
            else {
                WaitDialog l = new WaitDialog(a);
                manager.getIRCategoryBrandControlIndexes(a, new GetCategoryBrandIndexesCallback() {
                    @Override
                    public void onSuccess(List<IRIndex> indexes) {
                        l.stop();
                        a.selectedBrand.indexes = indexes;
                        a.showIndexes(brand,indexes,token);
                    }

                    @Override
                    public void onError(String error) {
                        l.stop();
                        new MessageDialog(error,"error",a);
                    }
                });
            }
        });
    }

    @Override
    public int getItemCount() {
        return brands.size();
    }

    public static class HOLDER extends RecyclerView.ViewHolder {
        TextView name,id;
        public HOLDER(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.textView79);
            id = itemView.findViewById(R.id.textView80);
        }
    }
}
